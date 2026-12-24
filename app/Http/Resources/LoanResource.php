<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'loan_date' => $this->loan_date?->format('d/m/Y'),
            'due_date' => $this->due_date?->format('d/m/Y'),
            'return_date' => $this->return_date?->format('d/m/Y'),
            'book' => [
                'id' => $this->book?->id,
                'title' => $this->book?->title,
                'author' => $this->book?->author,
                'cover_url' => $this->book?->coverUrl(),
            ],
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
                'email' => $this->user?->email,
            ],
            'processed_by' => $this->processedBy?->name,
            'created_at' => $this->created_at,
        ];
    }
}
