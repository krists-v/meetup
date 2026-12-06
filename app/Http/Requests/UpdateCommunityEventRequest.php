<?php

namespace App\Http\Requests;

use App\Models\CommunityEvent;

class UpdateCommunityEventRequest extends StoreCommunityEventRequest
{
    public function authorize(): bool
    {
        $event = $this->route('communityEvent');

        return $event instanceof CommunityEvent && ($this->user()?->can('update', $event) ?? false);
    }
}
