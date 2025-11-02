
<?php

namespace YourVendor\LangEditor\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use YourVendor\LangEditor\Contracts\LangRepository;
use YourVendor\LangEditor\Http\Requests\SaveRequest;
use YourVendor\LangEditor\Http\Requests\BulkSaveRequest;

class LangController extends BaseController
{
    public function __construct(protected LangRepository $repo) {}

    public function locales() { return response()->json(['data' => $this->repo->locales()]); }

    public function index(Request $request)
    {
        $data = $this->repo->all(
            $request->string('locale'),
            $request->has('group') ? $request->input('group') : null,
            $request->input('q'),
            (int) $request->input('page', 1),
            (int) $request->input('per_page', 50)
        );
        return response()->json(['data' => $data]);
    }

    public function save(SaveRequest $request)
    {
        $res = $this->repo->put(
            $request->input('locale'),
            $request->input('group'),
            $request->input('key'),
            $request->input('value'),
            $request->user()
        );
        return response()->json(['data' => $res]);
    }

    public function bulkSave(BulkSaveRequest $request)
    {
        $out = [];
        foreach ($request->input('items') as $item) {
            $out[] = $this->repo->put(
                $request->input('locale'),
                $item['group'] ?? null,
                $item['key'],
                $item['value'] ?? null,
                $request->user()
            );
        }
        return response()->json(['data' => $out]);
    }
}
