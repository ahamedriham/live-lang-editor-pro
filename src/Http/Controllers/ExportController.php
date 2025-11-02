
<?php

namespace YourVendor\LangEditor\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use YourVendor\LangEditor\Contracts\LangRepository;
use YourVendor\LangEditor\Services\Exporter;

class ExportController extends BaseController
{
    public function __construct(
        protected LangRepository $repo,
        protected Exporter $exporter
    ) {}

    public function downloadFile(Request $request)
    {
        $locale = (string) $request->query('locale', '');
        $group  = $request->has('group') ? $request->query('group') : null;

        if ($locale === '') {
            return response()->json(['message' => 'locale is required'], 422);
        }

        $path = $this->exporter->resolvePath($locale, $group);
        if (!is_file($path)) {
            $this->exporter->ensureEmptyFile($path, is_null($group));
        }

        $filename = is_null($group) ? "{$locale}.json" : "{$locale}_{$group}.php";
        $mime = is_null($group) ? 'application/json' : 'text/x-php';

        return response()->download($path, $filename, ['Content-Type' => $mime]);
    }

    public function downloadChangedZip(Request $request)
    {
        $since = $request->input('since');
        if (!$since) return response()->json(['message' => 'since is required'], 422);

        $locales = (array) $request->input('locales', []);
        $groups  = (array) $request->input('groups', []);
        $includeJson = filter_var($request->input('include_json', true), FILTER_VALIDATE_BOOLEAN);
        $includePhp  = filter_var($request->input('include_php', true), FILTER_VALIDATE_BOOLEAN);

        $query = DB::table(config('lang-editor.audit.table', 'translation_audit'))
            ->select('locale','group')
            ->where('committed_at', '>=', $since)
            ->distinct();
        if ($locales) $query->whereIn('locale', $locales);
        if ($groups)  $query->whereIn('group', $groups);
        $rows = $query->get()->map(fn($r) => ['locale' => $r->locale, 'group' => $r->group])->all();

        $rows = array_values(array_filter($rows, function($r) use ($includeJson, $includePhp) {
            return (is_null($r['group']) && $includeJson) || (!is_null($r['group']) && $includePhp);
        }));

        if (!$rows) return response()->json(['message' => 'No changed files found.'], 404);

        $tmpZip = $this->exporter->buildZipFromPairs($rows);
        return response()->download($tmpZip, $this->exporter->zipName('changed'), [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function downloadAllZip(Request $request)
    {
        $locales = (array) $request->input('locales', []);
        $groups  = (array) $request->input('groups', []);
        $includeJson = filter_var($request->input('include_json', true), FILTER_VALIDATE_BOOLEAN);
        $includePhp  = filter_var($request->input('include_php', true), FILTER_VALIDATE_BOOLEAN);

        $pairs = [];
        $allLocales = $locales ?: $this->repo->locales();
        foreach ($allLocales as $locale) {
            if ($includeJson) $pairs[] = ['locale' => $locale, 'group' => null];
            if ($includePhp) {
                $gs = $groups ?: $this->repo->groups($locale);
                foreach ($gs as $g) $pairs[] = ['locale' => $locale, 'group' => $g];
            }
        }

        $tmpZip = $this->exporter->buildZipFromPairs($pairs);
        return response()->download($tmpZip, $this->exporter->zipName('all'), [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }
}
