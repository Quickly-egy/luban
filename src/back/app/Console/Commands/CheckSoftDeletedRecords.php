<?php

namespace App\Console\Commands;

use App\Models\Faq;
use App\Models\FaqCategory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckSoftDeletedRecords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:soft-deleted';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for soft-deleted records in the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for soft-deleted records...');

        // Check FAQ Categories
        $softDeletedCategories = FaqCategory::onlyTrashed()->get();
        $this->info('Soft-deleted FAQ Categories: ' . $softDeletedCategories->count());
        
        if ($softDeletedCategories->count() > 0) {
            $this->table(
                ['ID', 'Name', 'Deleted At'],
                $softDeletedCategories->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'deleted_at' => $category->deleted_at
                    ];
                })->toArray()
            );
        }

        // Check FAQs
        $softDeletedFaqs = Faq::onlyTrashed()->get();
        $this->info('Soft-deleted FAQs: ' . $softDeletedFaqs->count());
        
        if ($softDeletedFaqs->count() > 0) {
            $this->table(
                ['ID', 'Category ID', 'Question', 'Deleted At'],
                $softDeletedFaqs->map(function ($faq) {
                    return [
                        'id' => $faq->id,
                        'category_id' => $faq->category_id,
                        'question' => $faq->question,
                        'deleted_at' => $faq->deleted_at
                    ];
                })->toArray()
            );
        }

        // Check direct database records
        $this->info('Direct database check:');
        
        $categoryRecords = DB::select('SELECT * FROM faq_categories WHERE deleted_at IS NOT NULL');
        $this->info('SQL check - FAQ Categories with deleted_at: ' . count($categoryRecords));
        
        $faqRecords = DB::select('SELECT * FROM faqs WHERE deleted_at IS NOT NULL');
        $this->info('SQL check - FAQs with deleted_at: ' . count($faqRecords));
        
        return Command::SUCCESS;
    }
}
