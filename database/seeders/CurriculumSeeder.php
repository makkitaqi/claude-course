<?php

namespace Database\Seeders;

use App\Enums\ExerciseType;
use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * يحمّل منهج الملحق 1: دورة واحدة، 4 مستويات، 12 وحدة، ولكل وحدة دروس وتمرين.
 * يعمل مرة واحدة: إن وُجدت الدورة لا يعدّل عليها حتى لا يمسح تعديلات الإدارة.
 * الأسعار صفر مبدئياً وتُحدَّد من لوحة الإدارة.
 */
class CurriculumSeeder extends Seeder
{
    public const COURSE_SLUG = 'claude-for-work';

    public function run(): void
    {
        if (Course::withTrashed()->where('slug', self::COURSE_SLUG)->exists()) {
            $this->command?->info('منهج الدورة موجود مسبقاً، لم يُعدَّل.');

            return;
        }

        DB::transaction(function (): void {
            $course = Course::create([
                'title' => 'العمل مع Claude: من الأساسيات إلى المتقدم',
                'slug' => self::COURSE_SLUG,
                'description' => 'دورة عملية عن بعد تعلّم الموظفين بلا خلفية تقنية أساسيات العمل مع Claude، بتدرج من المستوى الأساسي إلى المتقدم، مع تمرين تطبيقي في كل وحدة ومشروع ختامي وشهادة إتمام.',
                'is_published' => true,
            ]);

            foreach (self::curriculum() as $levelPosition => $levelData) {
                $level = $course->levels()->create([
                    'title' => $levelData['title'],
                    'description' => $levelData['description'],
                    'position' => $levelPosition + 1,
                    'price' => 0,
                    'unlock_threshold' => config('platform.unlock_threshold'),
                ]);

                foreach ($levelData['modules'] as $modulePosition => $moduleData) {
                    $module = $level->modules()->create([
                        'title' => $moduleData['title'],
                        'position' => $modulePosition + 1,
                    ]);

                    foreach ($moduleData['lessons'] as $lessonPosition => $lessonTitle) {
                        $module->lessons()->create([
                            'title' => $lessonTitle,
                            'position' => $lessonPosition + 1,
                            'is_free_preview' => $levelPosition === 0 && $modulePosition === 0 && $lessonPosition === 0,
                        ]);
                    }

                    $module->exercises()->create([
                        'title' => $moduleData['exercise'],
                        'type' => $moduleData['exercise_type'] ?? ExerciseType::Text,
                    ]);
                }
            }
        });

        $this->command?->info('حُمّل منهج الدورة: 4 مستويات و12 وحدة.');
    }

    /**
     * @return array<int, array{title: string, description: string, modules: array<int, array{title: string, lessons: array<int, string>, exercise: string, exercise_type?: ExerciseType}>}>
     */
    public static function curriculum(): array
    {
        return [
            [
                'title' => 'الأساسيات',
                'description' => 'معيار الإتمام: يحوّل طلباً من سطر واحد إلى طلب كامل ويكتشف الخطأ المتعمد.',
                'modules' => [
                    [
                        'title' => 'التعرف على Claude',
                        'lessons' => ['ما الذكاء الاصطناعي التوليدي', 'كيف يعمل Claude', 'لماذا يخطئ (الهلوسة)', 'جولة في الواجهة'],
                        'exercise' => 'أول محادثة وتقييم الجواب',
                    ],
                    [
                        'title' => 'صياغة الطلب والتحقق',
                        'lessons' => ['معادلة الطلب (سياق، مهمة، صيغة، مثال)', 'التحسين بالتكرار', 'التحقق من المخرجات', 'الخصوصية'],
                        'exercise' => 'رسالة رسمية وتلخيص مستند، واكتشاف خطأ متعمد',
                    ],
                ],
            ],
            [
                'title' => 'الاستخدام اليومي',
                'description' => 'معيار الإتمام: ينجز مهمة عمل كاملة من الملف الخام إلى المخرج النهائي.',
                'modules' => [
                    [
                        'title' => 'الملفات والصور والبحث',
                        'lessons' => ['رفع الملفات والجداول', 'تحليل الصور', 'البحث على الويب ومتى نثق به'],
                        'exercise' => 'استخراج معلومات من مستند حقيقي',
                        'exercise_type' => ExerciseType::File,
                    ],
                    [
                        'title' => 'الكتابة والتحرير والترجمة',
                        'lessons' => ['كتابة التقارير والبريد', 'التحرير', 'الترجمة', 'الأسلوب الشخصي والتفضيلات'],
                        'exercise' => 'تقرير طويل إلى ملخص تنفيذي',
                    ],
                    [
                        'title' => 'Artifacts',
                        'lessons' => ['إنشاء صفحة أو جدول أو عرض', 'التعديل بالمحادثة', 'المشاركة والتنزيل'],
                        'exercise' => 'جدول متابعة لمهمة من عمل المتدرب',
                    ],
                ],
            ],
            [
                'title' => 'سير العمل الاحترافي',
                'description' => 'معيار الإتمام: مساعد يعمل ويعطي نتائج مقبولة في 5 حالات مختلفة.',
                'modules' => [
                    [
                        'title' => 'Projects',
                        'lessons' => ['فكرة المشاريع', 'التعليمات الثابتة', 'الملفات المرجعية', 'الاختبار والتحسين'],
                        'exercise' => 'مشروع لمهمة متكررة',
                    ],
                    [
                        'title' => 'Skills والبحث المعمّق والبيانات',
                        'lessons' => ['القوالب وSkills', 'البحث المعمّق ومراجعة المصادر', 'تحليل البيانات'],
                        'exercise' => 'قالب قابل لإعادة الاستخدام وتقرير بحثي',
                    ],
                    [
                        'title' => 'الموصلات',
                        'lessons' => ['ربط البريد والتقويم والملفات', 'الصلاحيات والمخاطر', 'اعتماد الإنسان'],
                        'exercise' => 'مساعد وظيفي يعمل على 5 حالات',
                    ],
                ],
            ],
            [
                'title' => 'المتقدم',
                'description' => 'معيار الإتمام: مشروع ختامي يقيس الوقت قبل وبعد ويتضمن نقطة مراجعة بشرية وسياسة بيانات.',
                'modules' => [
                    [
                        'title' => 'Claude Code',
                        'lessons' => ['ما هو ومن يحتاجه', 'أمثلة غير برمجية (ملفات، بيانات)', 'سكربتات صغيرة'],
                        'exercise' => 'تنظيف ملف بيانات أو معالجة ملفات بالجملة',
                        'exercise_type' => ExerciseType::File,
                    ],
                    [
                        'title' => 'الوكلاء والأتمتة',
                        'lessons' => ['المحادثة مقابل الوكيل', 'المهام المجدولة', 'التقارير الدورية'],
                        'exercise' => 'مهمة مجدولة لتقرير أسبوعي',
                    ],
                    [
                        'title' => 'MCP وAPI',
                        'lessons' => ['ربط الأدوات الداخلية عبر MCP', 'فكرة API ومتى تحتاجها الشركة'],
                        'exercise' => 'خطة ربط أداة من عمل المتدرب',
                    ],
                    [
                        'title' => 'الجودة والأمان والمشروع الختامي',
                        'lessons' => ['قياس الجودة بحالات اختبار', 'التكلفة وحماية البيانات', 'سياسة الاستخدام داخل الجهة', 'عرض المشاريع'],
                        'exercise' => 'المشروع الختامي: أتمتة عملية متكررة',
                        'exercise_type' => ExerciseType::File,
                    ],
                ],
            ],
        ];
    }
}
