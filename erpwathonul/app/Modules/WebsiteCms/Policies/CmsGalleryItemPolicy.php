<?php

namespace App\Modules\WebsiteCms\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\WebsiteCms\Models\CmsGalleryItem;

class CmsGalleryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.gallery.view');
    }

    public function manage(User $user, ?CmsGalleryItem $item = null): bool
    {
        return $user->can('cms.gallery.manage');
    }
}
