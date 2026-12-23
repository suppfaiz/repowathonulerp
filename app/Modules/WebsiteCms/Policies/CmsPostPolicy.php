<?php

namespace App\Modules\WebsiteCms\Policies;

use App\Modules\CoreSystem\Models\User;
use App\Modules\WebsiteCms\Models\CmsPost;

class CmsPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.posts.view');
    }

    public function manage(User $user, ?CmsPost $post = null): bool
    {
        return $user->can('cms.posts.manage');
    }
}
