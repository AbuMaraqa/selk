<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every form field must be valid UTF-8. Browsers always send UTF-8, but a scripted client can post
 * another encoding (e.g. cp1256 Arabic); such bytes pass "string|max" rules and then break JSON
 * encoding later (activity log, Inertia props) with a 500. They are rejected here as a validation
 * error instead: 422 for JSON clients, redirect-back-with-errors for forms.
 */
class RejectMalformedUtf8
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $errors = [];
            $this->scan($request->request->all(), '', $errors);
            $this->scan($request->query->all(), '', $errors);

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        }

        return $next($request);
    }

    /**
     * @param  array<mixed>  $input
     * @param  array<string, string>  $errors
     */
    private function scan(array $input, string $prefix, array &$errors): void
    {
        foreach ($input as $key => $value) {
            $name = mb_check_encoding((string) $key, 'UTF-8') ? $prefix.$key : rtrim($prefix, '.').'_input';
            if (is_array($value)) {
                $this->scan($value, $name.'.', $errors);
            } elseif (is_string($value) && ! mb_check_encoding($value, 'UTF-8')) {
                $errors[$name] = (string) __('validation.encoding', ['attribute' => str_replace(['_', '.'], ' ', $name), 'encoding' => 'UTF-8']);
            }
        }
    }
}
