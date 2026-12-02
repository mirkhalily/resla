<?php
namespace App;

class Validator
{
    private array $errors = [];
    private array $data;

    public function __construct(array $data)
    {
        $this->data = self::normalizeAll($data);
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    /**
     * نرمال‌سازی خودکار همه‌ی رشته‌ها (به‌جز رمزها و توکن‌ها)
     * - ارقام فارسی/عربی → لاتین
     * - حروف عربی → فارسی
     */
    private static function normalizeAll(array $data): array
    {
        $skip = [
            'password', 'password_confirmation',
            'current_password', 'new_password', 'new_password_confirmation',
            'captcha',
        ];
        foreach ($data as $k => $v) {
            if (in_array($k, $skip, true) || str_starts_with((string)$k, '_')) {
                continue;
            }
            if (is_string($v) && $v !== '') {
                $data[$k] = digits_to_latin(fa_normalize($v));
            }
        }
        return $data;
    }

    public function required(string $field, ?string $label = null): self
    {
        $value = trim((string) ($this->data[$field] ?? ''));
        if ($value === '') {
            $this->errors[$field] = ($label ?? $field) . ' الزامی است.';
        }
        return $this;
    }

    public function max(string $field, int $max, ?string $label = null): self
    {
        if (mb_strlen((string) ($this->data[$field] ?? '')) > $max) {
            $this->errors[$field] = ($label ?? $field) . " نمی‌تواند بیش از {$max} کاراکتر باشد.";
        }
        return $this;
    }

    public function min(string $field, int $min, ?string $label = null): self
    {
        if (mb_strlen((string) ($this->data[$field] ?? '')) < $min) {
            $this->errors[$field] = ($label ?? $field) . " باید حداقل {$min} کاراکتر باشد.";
        }
        return $this;
    }

    public function integer(string $field, ?string $label = null): self
    {
        if (!is_numeric($this->data[$field] ?? null)) {
            $this->errors[$field] = ($label ?? $field) . ' باید عدد باشد.';
        }
        return $this;
    }

    public function between(string $field, int $min, int $max, ?string $label = null): self
    {
        $v = (int) ($this->data[$field] ?? 0);
        if ($v < $min || $v > $max) {
            $this->errors[$field] = ($label ?? $field) . " باید بین {$min} و {$max} باشد.";
        }
        return $this;
    }

    public function nationalId(string $field, string $label = 'کد ملی'): self
    {
        $v = NationalId::normalize((string) ($this->data[$field] ?? ''));
        if (!NationalId::isValid($v)) {
            $this->errors[$field] = "{$label} نامعتبر است.";
        } else {
            $this->data[$field] = $v;
        }
        return $this;
    }

    public function dateJalali(string $field, string $label = 'تاریخ'): self
    {
        // پس از نرمال‌سازی، فقط ارقام لاتین باقی مانده
        $v = trim((string) ($this->data[$field] ?? ''));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $v, $m)) {
            $this->errors[$field] = "{$label} باید به شکل ۱۴۰۳/۰۵/۱۲ باشد.";
            return $this;
        }
        // اعتبارسنجی واقعی با تبدیل به میلادی
        $greg = JalaliDate::parse($v);
        if ($greg === null) {
            $this->errors[$field] = "{$label} معتبر نیست.";
        }
        return $this;
    }

    public function email(string $field, string $label = 'ایمیل'): self
    {
        if (!empty($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "{$label} معتبر نیست.";
        }
        return $this;
    }

    public function in(string $field, array $values, ?string $label = null): self
    {
        if (!in_array($this->data[$field] ?? null, $values, true)) {
            $this->errors[$field] = ($label ?? $field) . ' مقدار نامعتبر دارد.';
        }
        return $this;
    }

    public function fails(): bool { return !empty($this->errors); }
    public function errors(): array { return $this->errors; }

    public function validated(): array
    {
        $result = [];
        foreach ($this->data as $key => $value) {
            if (str_starts_with((string) $key, '_')) continue;
            $result[$key] = $value;
        }
        return $result;
    }
}