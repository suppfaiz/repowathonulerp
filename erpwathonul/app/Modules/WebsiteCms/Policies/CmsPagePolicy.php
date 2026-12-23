<?php

namespace App\Modules\WebsiteCms\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\WebsiteCms\Models\CmsPage;

class CmsPagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.pages.view');
    }

    public function manage(User $user, ?CmsPage $page = null): bool
    {
        return $user->can('cms.pages.manage');
    }
}
