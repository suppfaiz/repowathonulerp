<?php

namespace App\Modules\Inventaris\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventaris\Models\Asset;
use App\Modules\Inventaris\Services\AssetSetup;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Support\Spreadsheets\SpreadsheetSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function __construct(private readonly AuditLogService $audit)
    {
    }

    public function activate(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        try {
            Cache::lock('inventory-setup', 60)->get(function (): void {
                if (! AssetSetup::ready()) {
                    AssetSetup::install();
                    $this->audit->record('assets.activated', 'inventaris', 'Mengaktifkan inventaris aset pondok.');
                }
            });
        } catch (QueryException $e) {
            report($e);

            return back()->with('error', 'Aktivasi belum berhasil. Periksa izin pembuatan tabel di cPanel.');
        }

        return to_route('assets.index');
    }

    private function filtered(Request $request): Builder
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:80'],
            'condition' => ['nullable', 'string', Rule::in(array_keys(Asset::CONDITIONS))],
            'archived' => ['sometimes', 'boolean'],
        ]);
        $query = Asset::query();
        if ($request->boolean('archived')) {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }
        foreach (['category', 'condition'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where($field, $filters[$field]);
            }
        }
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $q) => $q->where('name', 'like', $term)->orWhere('code', 'like', $term)
                ->orWhere('location', 'like', $term)->orWhere('custodian', 'like', $term));
        }

        return $query;
    }

    public function index(Request $request): View
    {
        if (! AssetSetup::ready()) {
            return view('modules.inventaris.activate');
        }

        $query = $this->filtered($request);
        $condition = $query->getQuery()->getGrammar()->wrap('condition');
        $totals = (clone $query)->selectRaw('SUM(quantity) AS units, SUM(quantity * unit_cost) AS value_sum')
            ->selectRaw('SUM(CASE WHEN unit_cost IS NULL THEN quantity ELSE 0 END) AS unpriced')
            ->selectRaw("SUM(CASE WHEN {$condition} <> ? THEN quantity ELSE 0 END) AS damaged", ['baik'])
            ->first();

        return view('modules.inventaris.index', [
            'assets' => $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(15)->withQueryString(),
            'totals' => $totals,
            'archived' => $request->boolean('archived'),
            'categories' => Asset::distinct()->orderBy('category')->pluck('category'),
            'conditions' => Asset::CONDITIONS,
        ]);
    }

    public function export(Request $request, SpreadsheetSanitizer $sanitizer): StreamedResponse
    {
        abort_unless(AssetSetup::ready(), 409);
        $query = $this->filtered($request);
        $this->audit->record('assets.exported', 'inventaris', 'Mengunduh daftar aset CSV.');

        return response()->streamDownload(function () use ($query, $sanitizer): void {
            $file = fopen('php://output', 'wb');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Kode', 'Nama aset', 'Kategori', 'Lokasi', 'Penanggung jawab', 'Kondisi', 'Jumlah', 'Harga per unit (Rp)', 'Nilai perolehan (Rp)', 'Tanggal perolehan', 'Status', 'Catatan'], ';', '"', '');
            foreach ($query->lazyById(300) as $asset) {
                fputcsv($file, $sanitizer->sanitizeRow([
                    $asset->code, $asset->name, $asset->category, $asset->location, $asset->custodian,
                    Asset::CONDITIONS[$asset->condition], $asset->quantity, $asset->unit_cost, $asset->totalCost(),
                    $asset->acquired_on?->format('Y-m-d'), $asset->archived_at ? 'Arsip' : 'Aktif', $asset->notes,
                ]), ';', '"', '');
            }
            fclose($file);
        }, 'aset-pondok-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function show(Asset $asset): View
    {
        return view('modules.inventaris.show', [
            'asset' => $asset,
            'history' => AuditLog::where('auditable_type', Asset::class)->where('auditable_id', $asset->id)
                ->latest('id')->paginate(10),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        return AssetSetup::ready() ? $this->form(new Asset()) : to_route('assets.index');
    }

    public function edit(Asset $asset): View
    {
        abort_if($asset->archived_at, 409);

        return $this->form($asset);
    }

    private function form(Asset $asset): View
    {
        return view('modules.inventaris.form', [
            'asset' => $asset, 'conditions' => Asset::CONDITIONS,
            'categories' => Asset::distinct()->pluck('category')->merge(['Elektronik', 'Furnitur', 'Kendaraan', 'Tanah & bangunan', 'Perlengkapan kelas', 'Peralatan dapur'])->unique()->sort(),
            'locations' => Asset::distinct()->orderBy('location')->limit(100)->pluck('location'),
        ]);
    }

    private function validated(Request $request, ?Asset $asset = null): array
    {
        abort_unless(AssetSetup::ready(), 409);
        if (is_string($request->input('code'))) {
            $request->merge(['code' => Str::upper($request->input('code'))]);
        }
        $data = $request->validate([
            'code' => [$asset ? 'required' : 'nullable', 'string', 'max:48', 'regex:~^[A-Z0-9][A-Z0-9._/-]*$~D', Rule::unique('inventory_assets')->ignore($asset?->id)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'location' => ['required', 'string', 'max:150'],
            'condition' => ['required', 'string', Rule::in(array_keys(Asset::CONDITIONS))],
            'quantity' => ['required', 'integer', 'between:1,99999'],
            'unit_cost' => ['nullable', 'integer', 'between:0,9999999999999'],
            'acquired_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:today'],
            'custodian' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ], [
            'code.unique' => 'Kode aset sudah digunakan, termasuk pada data arsip.',
            'code.regex' => 'Gunakan huruf, angka, titik, garis miring, tanda hubung atau garis bawah.',
            'acquired_on.before_or_equal' => 'Tanggal perolehan tidak boleh melewati hari ini.',
            'quantity.between' => 'Jumlah harus antara 1 dan 99.999 unit.',
            'unit_cost.between' => 'Harga per unit harus antara Rp0 dan Rp9.999.999.999.999.',
        ]);
        $data['code'] ??= 'AST-'.Str::upper(Str::random(8));

        return $data;
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save(new Asset(), $this->validated($request), 'created');
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        return $this->save($asset, $this->validated($request, $asset), 'updated');
    }

    public function archive(Asset $asset): RedirectResponse
    {
        return $this->save($asset, [], 'archived');
    }

    public function restore(Asset $asset): RedirectResponse
    {
        return $this->save($asset, [], 'restored');
    }

    private function save(Asset $asset, array $data, string $event): RedirectResponse
    {
        $label = match ($event) {
            'created' => 'Aset dicatat', 'updated' => 'Aset diperbarui',
            'archived' => 'Aset diarsipkan', 'restored' => 'Aset dipulihkan',
        };
        $revision = $asset->exists ? request()->validate(['revision' => 'required|integer|min:1'])['revision'] : null;

        try {
            $saved = DB::transaction(function () use ($asset, $data, $event, $label, $revision): ?Asset {
                $record = $asset->exists ? Asset::lockForUpdate()->findOrFail($asset->id) : $asset;
                if ($record->exists && ($record->revision !== (int) $revision || (bool) $record->archived_at !== ($event === 'restored'))) {
                    return null;
                }

                $before = $record->only(['location', 'condition', 'quantity']);
                if ($event === 'archived' || $event === 'restored') {
                    $record->archived_at = $event === 'archived' ? now() : null;
                } else {
                    $record->fill($data);
                }
                if ($record->exists) {
                    $record->revision++;
                }
                $record->save();
                $this->audit->record(
                    'assets.'.$event,
                    'inventaris',
                    $label.' · '.$record->code,
                    auditableType: Asset::class,
                    auditableId: $record->id,
                    oldValues: $event === 'created' ? null : $before,
                    newValues: $record->only(['location', 'condition', 'quantity'])
                );

                return $record;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Kode aset sudah digunakan.']);
        }

        if (! $saved) {
            return to_route('assets.show', $asset)->with('error', 'Data sudah berubah. Periksa versi terbaru sebelum melanjutkan.');
        }

        return to_route('assets.show', $saved)->with('status', $label.'.');
    }
}
