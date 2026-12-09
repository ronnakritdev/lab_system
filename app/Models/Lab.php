<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lab extends Model
{
    protected $fillable = [
        'code', 'name', 'slug', 'location', 'objective',
        'research_topics', 'cover_image', 'detail_image',
    ];

    public function getRouteKeyName(): string { return 'slug'; }

    public function equipment(): HasMany { return $this->hasMany(Equipment::class); }

    public function admins(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'admin');
    }

    public function getResearchTopicListAttribute(): array
    {
        $lines = preg_split('/\r\n|\n/', (string) $this->research_topics);
        return array_values(array_filter(array_map('trim', $lines)));
    }

    // ==========================================
    // เพิ่มโค้ดส่วนนี้ต่อไว้ด้านล่างสุด (ก่อนปิด } ของคลาส)
    // ==========================================
    private function imageUrl(?string $path, string $fallback): string
    {
        if (! $path) return $fallback;
        return str_starts_with($path, 'images/') ? asset($path) : asset('storage/' . $path);
    }

    public function getCoverUrlAttribute(): string
    {
        return $this->imageUrl($this->cover_image, 'https://placehold.co/600x400?text=' . urlencode($this->code));
    }

    public function getDetailUrlAttribute(): string
    {
        return $this->imageUrl($this->detail_image ?: $this->cover_image,
            'https://placehold.co/1200x400?text=' . urlencode($this->name));
    }
}