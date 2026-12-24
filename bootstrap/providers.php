<?php

use App\Modules\AbsensiPerizinan\AbsensiPerizinanServiceProvider;
use App\Modules\CoreSystem\CoreSystemServiceProvider;
use App\Modules\Inventaris\InventarisServiceProvider;
use App\Modules\KeuanganPondok\KeuanganPondokServiceProvider;
use App\Modules\ManajemenAkademik\ManajemenAkademikServiceProvider;
use App\Modules\ManajemenAsrama\ManajemenAsramaServiceProvider;
use App\Modules\MasterDataPegawai\MasterDataPegawaiServiceProvider;
use App\Modules\MasterDataSantri\MasterDataSantriServiceProvider;
use App\Modules\PortalSantriWali\PortalSantriWaliServiceProvider;
use App\Modules\PpdbOnline\PpdbOnlineServiceProvider;
use App\Modules\RaporOnline\RaporOnlineServiceProvider;
use App\Modules\ReportingAnalytics\ReportingAnalyticsServiceProvider;
use App\Modules\SystemSettingsAudit\SystemSettingsAuditServiceProvider;
use App\Modules\TahfidzKeagamaan\TahfidzKeagamaanServiceProvider;
use App\Modules\WebsiteCms\WebsiteCmsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    CoreSystemServiceProvider::class,
    SystemSettingsAuditServiceProvider::class,
    MasterDataSantriServiceProvider::class,
    MasterDataPegawaiServiceProvider::class,
    ManajemenAkademikServiceProvider::class,
    RaporOnlineServiceProvider::class,
    WebsiteCmsServiceProvider::class,
    PpdbOnlineServiceProvider::class,
    InventarisServiceProvider::class,
    KeuanganPondokServiceProvider::class,
    ManajemenAsramaServiceProvider::class,
    AbsensiPerizinanServiceProvider::class,
    TahfidzKeagamaanServiceProvider::class,
    ReportingAnalyticsServiceProvider::class,
    PortalSantriWaliServiceProvider::class,
];
