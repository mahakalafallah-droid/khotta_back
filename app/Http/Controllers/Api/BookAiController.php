<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BookAiController extends Controller
{
    public function describeFromCover(Request $request)
    {
        $request->validate([
            'cover_file' => 'nullable|image|max:5120',
            'cover_url'  => 'nullable|url',
            'title'      => 'nullable|string|max:255',
            'author'     => 'nullable|string|max:255',
        ]);

        if (!$request->hasFile('cover_file') && !$request->filled('cover_url')) {
            return response()->json(['message' => 'يرجى إرفاق صورة الغلاف.'], 422);
        }

        $parts = [];

        if ($request->hasFile('cover_file')) {
            $file = $request->file('cover_file');
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $file->getMimeType(),
                    'data'      => base64_encode(file_get_contents($file->getRealPath())),
                ]
            ];
        }

        $contextTitle  = $request->input('title', '');
        $contextAuthor = $request->input('author', '');

        $prompt = <<<PROMPT
أنت مساعد تحريري لمكتبة "حروف". انظر إلى صورة غلاف الكتاب وأعد JSON فقط بدون علامات ماركداون:
العنوان المتاح إن وجد: "{$contextTitle}"، المؤلف: "{$contextAuthor}".

المطلوب:
{
  "title": "عنوان الكتاب المستخرج من الغلاف",
  "author": "اسم المؤلف المستخرج من الغلاف",
  "category": "واحد فقط من: روايات، فكر وفلسفة، تاريخ، علوم وتكنولوجيا، تطوير ذات، ريادة وأعمال، أطفال ونشء",
  "summary": "نبذة تسويقية مشوقة وجذابة باللغة العربية الفصحى من 3 أسطر تناسب بطاقة الكتاب"
}
PROMPT;

        $parts[] = ['text' => $prompt];

        $apiKey = env('GEMINI_API_KEY');
        $model  = env('GEMINI_VISION_MODEL', 'gemini-1.5-flash');

        if (empty($apiKey)) {
            return response()->json(['message' => 'مفتاح GEMINI_API_KEY غير موجود في ملف .env'], 500);
        }

        try {
            // إضافة withoutVerifying() لتجاوز خطأ SSL في بيئة السيرفر المحلي
            $response = Http::withoutVerifying()
                ->timeout(30)
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    [
                        'contents' => [
                            ['parts' => $parts]
                        ],
                        'generationConfig' => [
                            'responseMimeType' => 'application/json',
                            'temperature' => 0.3,
                        ]
                    ]
                );

            if ($response->failed()) {
                Log::error('Gemini API Error: ' . $response->body());
                return response()->json([
                    'message' => 'تعذر الحصول على استجابة من الذكاء الاصطناعي.',
                    'details' => $response->json(),
                ], 502);
            }

            $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text', '{}');
            $cleanText = trim(str_replace(['```json', '```'], '', $rawText));
            $decoded = json_decode($cleanText, true) ?: [];

            return response()->json([
                'title'    => $decoded['title'] ?? $contextTitle,
                'author'   => $decoded['author'] ?? $contextAuthor,
                'category' => $decoded['category'] ?? 'روايات',
                'summary'  => $decoded['summary'] ?? 'عمل معرفي مميز يثري الفكر ويقدم تجربة مطالعة استثنائية.',
            ]);
        } catch (\Exception $e) {
            Log::error('AI Exception: ' . $e->getMessage());
            return response()->json(['message' => 'حدث استثناء أثناء الاتصال بالذكاء: ' . $e->getMessage()], 500);
        }
    }
}