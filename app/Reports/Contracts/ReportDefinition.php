<?php

namespace App\Reports\Contracts;

use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;

/**
 * العقد المعماري الموحد لتعريف أي تقرير في نظام سند المالي
 * (قرار 548 لسنة 1994)
 */
interface ReportDefinition
{
    /**
     * المعرّف الفريد للتقرير (مثال: members.roster)
     */
    public static function key(): string;

    /**
     * الوحدة أو القسم التابع له التقرير
     * members|subscriptions|loans|benefits|investments|finance|governance|system
     */
    public function module(): string;

    /**
     * اسم / عنوان التقرير بالعربية
     */
    public function title(): string;

    /**
     * وصف التقرير والهدف المحاسبي/الإداري منه
     */
    public function description(): string;

    /**
     * كود الصلاحية المطلوبة للوصول لهذا التقرير (مثال: reports.members.roster.view)
     */
    public function permission(): string;

    /**
     * مصفوفة حقول الفلاتر المعتمدة للتقرير
     *
     * @return array<int, FilterField>
     */
    public function filters(): array;

    /**
     * مصفوفة تعريف الأعمدة ومحاذاة القيم والإجماليات
     *
     * @return array<int, ColumnDef>
     */
    public function columns(): array;

    /**
     * بناء استعلام البيانات (Eloquent Builder / Query Builder / null)
     */
    public function query(array $filters);

    /**
     * استرجاع صفوف البيانات على دفعات أو مصفوفة قابلة للتكرار
     *
     * @return iterable<int, mixed>
     */
    public function rows(array $filters): iterable;

    /**
     * حساب الإجماليات للأعمدة المالية أو العدادات [columnKey => formattedValue]
     *
     * @return array<string, mixed>
     */
    public function totals(array $filters): array;

    /**
     * اسم قالب Blade المخصص للتقرير (إن وُجد)؛ أو null للاعتماد على الجدول القياسي
     */
    public function view(): ?string;

    /**
     * البيانات الإضافية الممررة للقالب المخصص
     *
     * @return array<string, mixed>
     */
    public function viewData(array $filters): array;

    /**
     * اتجاه الصفحة: عمودي 'P' (Portrait) أو أفقي 'L' (Landscape)
     */
    public function orientation(): string;

    /**
     * هل التقرير وثيقة مالية رسمية تتطلب رقماً مسلسلاً معتمداً ورمز QR وتوقيعات؟
     */
    public function isOfficial(): bool;

    /**
     * هل التقرير ثقيل / كثيف البيانات يتطلب التنفيذ عبر صفوف الانتظار (Queue)؟
     */
    public function isHeavy(): bool;
}
