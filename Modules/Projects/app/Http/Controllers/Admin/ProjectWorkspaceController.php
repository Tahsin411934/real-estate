<?php

namespace Modules\Projects\Http\Controllers\Admin;

use Illuminate\Http\Request;

class ProjectWorkspaceController
{
    public function select(Request $request)
    {
        $data = $request->validate(['project_id' => ['nullable', 'integer', 'exists:projects,id']]);
        if (!empty($data['project_id'])) {
            $request->session()->put('platform.workspace_project_id', (int) $data['project_id']);
            return redirect()->route('admin.dashboard');
        }
        return $this->clear($request);
    }

    public function clear(Request $request)
    {
        $request->session()->forget('platform.workspace_project_id');
        return redirect()->route('platform.dashboard');
    }
}
