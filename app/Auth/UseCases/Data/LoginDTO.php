<?php


namespace App\Auth\UseCases\Data;

use App\Auth\UseCases\Requests\LoginRequest;

readonly class LoginDTO
{
    public function __construct(
        public string $email,
        public string $password,
    )
    {
    }

    public static function fromRequest(LoginRequest $request): self
    {
        $validated = $request->validated();

        return new self(
            email: (string)$validated['email'],
            password: (string)$validated['password'],
        );
    }

    public function toCredentials(): array
    {
        return [
            'email' => $this->email,
            'password' => $this->password,
        ];
    }
}
