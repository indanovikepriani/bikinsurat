<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\TemplateSurat;
use App\Models\Testimonial;
use App\Services\GeminiLetterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class LetterController extends Controller
{
    private const BATAM_POPULAR = [
        'Surat Keterangan Domisili Batam',
        'Surat Permohonan Magang Industri Batam',
        'Surat Penawaran Kerja Sama UMKM Batam',
        'Surat Lamaran Kerja Kawasan Industri Batam',
        'Surat Perjanjian Sewa Kost/Ruko Batam',
    ];

    public function landing(): View
    {
        $popularNames = self::BATAM_POPULAR;
        $templates = TemplateSurat::query()->ordered()->get();
        $popularTemplates = $templates->filter(fn (TemplateSurat $t) => in_array($t->nama_surat, $popularNames, true))->values();
        if ($popularTemplates->isEmpty()) {
            $popularTemplates = $templates->take(5)->values();
        }
        $featured = $popularTemplates->take(3);
        $testimonials = Testimonial::approved()->latest()->limit(6)->get();
        $approvedQuery = Testimonial::approved();
        $testimonialCount = (clone $approvedQuery)->count();
        $testimonialAverage = $testimonialCount ? round((float) (clone $approvedQuery)->avg('rating'), 1) : 0;
        $categories = $templates->groupBy('kategori')
            ->map(fn ($items, $name) => ['name' => $name, 'count' => $items->count()])
            ->values();

        $segments = [
            ['name' => 'UMKM Batam', 'desc' => 'Penawaran kerja sama, surat usaha, dan dokumen kemitraan.', 'icon' => 'store'],
            ['name' => 'Pekerja Kawasan FTZ', 'desc' => 'Lamaran kerja untuk perusahaan kawasan industri Batam.', 'icon' => 'briefcase'],
            ['name' => 'Pelajar & Mahasiswa', 'desc' => 'Permohonan magang dan praktik kerja industri di Batam.', 'icon' => 'file'],
            ['name' => 'Warga RT/RW', 'desc' => 'Surat domisili, pengantar, dan administrasi kependudukan.', 'icon' => 'map'],
        ];

        return view('landing', [
            'featuredTemplates' => $featured,
            'popularTemplates' => $popularTemplates,
            'templates' => $templates,
            'categories' => $categories,
            'segments' => $segments,
            'testimonials' => $testimonials,
            'testimonialCount' => $testimonialCount,
            'testimonialAverage' => $testimonialAverage,
            'stats' => ['templates' => $templates->count(), 'letters' => 1200, 'paid' => 480],
        ]);
    }

    public function generator(Request $request): View
    {
        $templates = TemplateSurat::query()->ordered()->get();
        $selectedTemplate = $templates->firstWhere('slug', $request->query('template'));
        $draftLetter = null;
        if (auth()->check() && $request->filled('surat')) {
            $draftLetter = Letter::where('user_id', auth()->id())
                ->where('letter_id', $request->query('surat'))
                ->first();
        }
        return view('generator', [
            'templates' => $templates,
            'selectedTemplate' => $selectedTemplate,
            'selectedTemplateId' => $selectedTemplate?->id ?? $draftLetter?->template_id,
            'selectedCategory' => $request->query('kategori'),
            'draftLetter' => $draftLetter,
            'popularNames' => self::BATAM_POPULAR,
        ]);
    }

    public function history(): View
    {
        $letters = auth()->check()
            ? Letter::where('user_id', auth()->id())->latest()->get()
            : collect();

        return view('history', ['letters' => $letters]);
    }

    public function destroyLetter(Letter $letter): JsonResponse
    {
        if (! auth()->check() || $letter->user_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke surat ini.');
        }

        $letter->delete();

        return response()->json(['success' => true, 'message' => 'Surat dihapus dari riwayat.']);
    }

    public function templates(): JsonResponse
    {
        $popular = self::BATAM_POPULAR;
        $templates = TemplateSurat::query()->ordered()->get()->map(function ($t) use ($popular) {
            return [
                'id'=>$t->id,'slug'=>$t->slug,'nama_surat'=>$t->nama_surat,'kategori'=>$t->kategori,'deskripsi'=>$t->deskripsi,
                'icon'=>$t->icon ?? 'document','is_pinned'=>(bool)($t->is_pinned ?? false),'is_popular'=>in_array($t->nama_surat,$popular,true) || (bool)($t->is_popular ?? false),
                'form_schema'=>$t->resolvedFormSchema(),
            ];
        })->values();
        return response()->json(['templates'=>$templates,'popular'=>$popular]);
    }

    public function extractDocumentFields(Request $request, GeminiLetterService $gemini): JsonResponse
    {
        $validated = $request->validate([
            'raw_text' => ['required', 'string', 'max:20000'],
            'fields' => ['required', 'array', 'min:1', 'max:80'],
            'fields.*.name' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_]+$/'],
            'fields.*.label' => ['nullable', 'string', 'max:160'],
            'fields.*.type' => ['nullable', 'string', Rule::in(['text', 'textarea', 'select', 'email', 'date', 'number'])],
            'fields.*.options' => ['sometimes', 'array', 'max:50'],
            'fields.*.options.*.value' => ['nullable', 'string', 'max:160'],
            'fields.*.options.*.label' => ['nullable', 'string', 'max:160'],
        ]);

        $extraction = $gemini->extractFormFields($validated['raw_text'], $validated['fields']);

        return response()->json([
            'success' => true,
            'fields' => $extraction['fields'] ?? [],
            'engine' => $extraction['engine'] ?? 'regex-fallback',
        ]);
    }

    public function generate(Request $request, GeminiLetterService $gemini): JsonResponse
    {
        $template = TemplateSurat::query()->findOrFail($request->input('template_id'));
        $schema = $template->resolvedFormSchema();
        $normalizedInput = $this->normalizedInput($request);
        $rules = $this->buildValidationRules($schema);
        $rules['template_id'] = ['required','integer', Rule::exists('templates_surat','id')];
        $rules['tone_style'] = ['nullable','string','max:40'];
        $rules['form_data'] = ['nullable','array'];
        $rules['kop_data'] = ['nullable','array'];
        $rules['kop_data.nama_instansi'] = ['nullable','string','max:160'];
        $rules['kop_data.alamat_instansi'] = ['nullable','string','max:255'];
        $rules['kop_data.telepon'] = ['nullable','string','max:60'];
        $rules['kop_data.email'] = ['nullable','email','max:120'];
        $rules['mode'] = ['nullable', Rule::in(['ai','manual'])];
        $rules['letter_id'] = ['nullable', 'string', 'max:100'];

        $validated = validator($normalizedInput, $rules, [], $this->validationAttributes($schema))->validate();
        $formData = $this->extractFormData($validated, $schema);
        $toneStyle = $this->normalizeToneStyle((string) ($validated['tone_style'] ?? 'formal'));
        $kopData = array_filter($validated['kop_data'] ?? [], fn($v)=>is_string($v) && trim($v)!=='');
        $wantsManual = ($validated['mode'] ?? 'ai') === 'manual' || ! $gemini->isConfigured();

        try {
            $result = $wantsManual ? $gemini->generateManual($template,$formData,$toneStyle,$kopData) : $gemini->generate($template,$formData,$toneStyle,$kopData);
        } catch (Throwable $e) {
            report($e);
            try {
                $result = $gemini->fallbackForManual($template,$formData,$toneStyle,$kopData);
            } catch (Throwable $fallbackError) {
                report($fallbackError);

                return response()->json([
                    'success' => false,
                    'message' => 'Maaf, draf surat gagal disusun. Periksa kembali data yang Anda isi lalu coba lagi.',
                ], 500);
            }
        }

        $structured = is_array($result['structured'] ?? null) ? $result['structured'] : [];
        $title = (string) ($result['title'] ?? ($structured['title'] ?? $template->nama_surat));
        $content = (string) ($result['content'] ?? '');
        $engine = (string) ($result['engine'] ?? ($wantsManual ? 'template-manual' : 'gemini'));
        $generatedAt = (string) ($result['generated_at'] ?? now()->toIso8601String());
        $title = $title ?: $template->nama_surat;
        $letter = null;

        if (auth()->check() && auth()->user()->role === 'user') {
            $attributes = [
                'template_id' => $template->id,
                'title' => $title,
                'category' => $template->kategori,
                'content' => $content,
                'structured' => $structured,
                'form_data' => $formData,
                'kop_data' => $kopData,
                'tone_style' => $toneStyle,
            ];
            $letter = ! empty($validated['letter_id'])
                ? Letter::where('user_id', auth()->id())->where('letter_id', $validated['letter_id'])->first()
                : null;

            if ($letter) {
                $letter->update($attributes);
            } else {
                $letter = Letter::create(array_merge($attributes, [
                    'user_id' => auth()->id(),
                    'letter_id' => 'letter-'.Str::uuid()->toString(),
                    'status' => 'draft',
                ]));
            }
        }

        $letterId = $letter?->letter_id ?: 'draft-'.Str::uuid()->toString();
        return response()->json([
            'success'=>true,
            'letter_id'=>$letterId,
            'title'=>$title,
            'category'=>$template->kategori,
            'content'=>$content,
            'structured'=>$structured,
            'engine'=>$engine,
            'generated_at'=>$generatedAt,
            'tanggal_label'=>$this->tanggalLabel($formData),
            'is_paid'=>(bool) $letter?->isPaid(),
            'saved'=>(bool) $letter,
        ]);
    }

    private function normalizedInput(Request $request): array
    {
        $input = $request->all();
        $formData = $input['form_data'] ?? [];
        if (!is_array($formData)) $formData = [];
        foreach ($input as $k=>$v) {
            if (in_array($k,['template_id','tone_style','form_data','kop_data','mode','letter_id','_token'],true)) continue;
            if (!array_key_exists($k,$formData)) $formData[$k]=$v;
        }
        $aliases = [
            'nama' => 'nama_pengirim',
            'alamat' => 'alamat_pengirim',
            'tujuan' => 'tujuan_penerima',
            'penerima' => 'penerima_nama',
            'telepon' => 'telepon_pengirim',
            'email' => 'email_pengirim',
        ];
        foreach ($aliases as $from => $to) {
            if (!array_key_exists($to, $formData) && array_key_exists($from, $formData) && $formData[$from] !== '') {
                $formData[$to] = $formData[$from];
            }
        }
        $input['form_data']=$formData;
        return $input;
    }

    private function buildValidationRules(array $schema): array
    {
        $rules=[];
        foreach (($schema['fields'] ?? []) as $field) {
            $name=$field['name']??null; $type=$field['type']??'text'; if(!$name) continue;
            $fr=[!empty($field['required'])?'required':'nullable'];
            if ($type==='number') $fr[]='numeric'; else { $fr[]='string'; $fr[]='max:'.($type==='textarea'?5000:255); }
            if ($type==='email') $fr[]='email';
            if ($type==='date') $fr[]='date';
            $rules['form_data.'.$name]=$fr;
        }
        return $rules;
    }

    private function validationAttributes(array $schema): array
    {
        $attrs=[]; foreach (($schema['fields']??[]) as $f) { if(!empty($f['name'])) $attrs['form_data.'.$f['name']] = Str::lower($f['label'] ?? $f['name']); } return $attrs;
    }

    private function extractFormData(array $validated, array $schema): array
    {
        $data=[]; foreach (($schema['fields']??[]) as $f) { $name=$f['name']??null; if(!$name) continue; $v=$validated['form_data'][$name]??null; if(is_string($v)) $v=trim($v); if($v!==null && $v!=='') $data[$name]=$v; } return $data;
    }

    private function normalizeToneStyle(string $tone): string
    {
        $map=['formal'=>'formal','modern'=>'modern','inggris'=>'inggris','bahasa_inggris'=>'inggris','english'=>'inggris','santun'=>'formal','tegas'=>'formal'];
        $key=Str::of($tone)->lower()->replace(['-',' '],'_')->value();
        return $map[$key] ?? 'formal';
    }

    private function tanggalLabel(array $formData): string
    {
        foreach (['tanggal_surat','tanggal','tanggal_mulai'] as $k) { $v=$formData[$k]??null; if(is_string($v)&&$v!==''){ try { return Carbon::parse($v)->locale('id')->translatedFormat('d F Y'); } catch(Throwable){ return $v; } } }
        return now()->locale('id')->translatedFormat('d F Y');
    }
}


