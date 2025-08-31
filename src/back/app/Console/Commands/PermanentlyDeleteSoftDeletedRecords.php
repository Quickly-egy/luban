<?php

namespace App\Console\Commands;

use App\Models\Faq;
use App\Models\FaqCategory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PermanentlyDeleteSoftDeletedRecords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:permanently {--model= : The model to delete (faq, category, or all)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Permanently delete soft-deleted records from the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $model = $this->option('model') ?? 'all';
        
        if ($model === 'all' || $model === 'faq') {
            $this->info('Permanently deleting soft-deleted FAQs...');
            $count = $this->deleteFaqs();
            $this->info("Permanently deleted {$count} FAQs.");
        }
        
        if ($model === 'all' || $model === 'category') {
            $this->info('Permanently deleting soft-deleted FAQ Categories...');
            $count = $this->deleteCategories();
            $this->info("Permanently deleted {$count} FAQ Categories.");
        }
        
        return Command::SUCCESS;
    }
    
    /**
     * Delete soft-deleted FAQs.
     */
    private function deleteFaqs(): int
    {
        $faqs = Faq::onlyTrashed()->get();
        $count = $faqs->count();
        
        foreach ($faqs as $faq) {
            $this->info("Deleting FAQ ID: {$faq->id}");
            $faq->forceDelete();
        }
        
        return $count;
    }
    
    /**
     * Delete soft-deleted FAQ Categories.
     */
    private function deleteCategories(): int
    {
        $categories = FaqCategory::onlyTrashed()->get();
        $count = $categories->count();
        
        foreach ($categories as $category) {
            // Delete related FAQs first
            $relatedFaqs = Faq::onlyTrashed()
                ->where('category_id', $category->id)
                ->get();
                
            foreach ($relatedFaqs as $faq) {
                $this->info("Deleting related FAQ ID: {$faq->id}");
                $faq->forceDelete();
            }
            
            $this->info("Deleting Category ID: {$category->id}");
            $category->forceDelete();
        }
        
        return $count;
    }
} 