<?php

namespace App\Contracts;

use App\Models\User;

interface Signable
{
    public function getKey();

    public function documentType(): string;

    public function documentTypeLabel(): string;

    public function documentStatus(): string;

    public function owningTeacherId(): ?int;

    public function isEditable(): bool;

    public function contentHash(): string;

    public function validateReadyForSign(): void;

    public function applySignoff(string $status, ?User $validator = null, ?string $validationNote = null): void;

    public function openForCorrection(string $reason): void;

    public function documentTitle(): string;

    public function documentSubtitle(): string;

    public function detailUrl(): string;
}
