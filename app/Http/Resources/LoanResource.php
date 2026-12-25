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
            // Solo lo ve el personal
            $this->mergeWhen($request->user()?->isCliente() === false, fn () => [
                'condition_out' => $this->condition_out,
                'condition_out_notes' => $this->condition_out_notes,
                'condition_in' => $this->condition_in,
                'condition_in_notes' => $this->condition_in_notes,
                'damaged' => (bool) $this->damaged,
            ]),
        ];
    }
}
