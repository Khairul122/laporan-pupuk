<?php

declare(strict_types=1);

namespace App\Core;

use App\Domain\Exception\ValidationException;
use App\Domain\ValueObject\Jumlah;

class Validator
{
    private array $data;
    private array $rules;
    private array $errors = [];

    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
    }

    public static function validate(array $data, array $rules): array
    {
        $validator = new self($data, $rules);
        $validator->execute();
        return $data;
    }

    public function execute(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rulesList = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $value = $this->data[$field] ?? null;

            foreach ($rulesList as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$ruleName, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                } else {
                    $ruleName = $rule;
                }

                $this->checkRule($field, $value, $ruleName, $params);
            }
        }

        if (!empty($this->errors)) {
            throw new ValidationException($this->errors);
        }
    }

    private function checkRule(string $field, mixed $value, string $rule, array $params): void
    {
        $fieldLabel = ucwords(str_replace('_', ' ', $field));

        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                    $this->addError($field, "$fieldLabel wajib diisi.");
                }
                break;

            case 'nullable':
                // Tidak melakukan pengecekan jika kosong
                break;

            case 'numeric':
                if ($value !== null && $value !== '' && !is_numeric($value)) {
                    $this->addError($field, "$fieldLabel harus berupa angka.");
                }
                break;

            case 'jumlah':
                // Khusus validasi desimal jumlah pupuk (format ID / US > 0)
                if ($value !== null && $value !== '') {
                    $norm = Jumlah::normalize($value);
                    if ($norm === null) {
                        $this->addError($field, "$fieldLabel harus berupa angka desimal yang valid.");
                    } elseif (bccomp($norm, '0.00', 2) <= 0) {
                        $this->addError($field, "$fieldLabel harus lebih besar dari 0.");
                    } elseif (bccomp($norm, '9999999999.99', 2) > 0) {
                        $this->addError($field, "$fieldLabel melebihi batas maksimum.");
                    }
                }
                break;

            case 'date':
                if ($value !== null && $value !== '') {
                    $d = \DateTime::createFromFormat('Y-m-d', (string) $value);
                    if (!$d || $d->format('Y-m-d') !== $value) {
                        $this->addError($field, "$fieldLabel harus berupa tanggal yang valid (YYYY-MM-DD).");
                    }
                }
                break;

            case 'max_date':
                // max_date:today atau max_date:Y-m-d
                if ($value !== null && $value !== '') {
                    $max = $params[0] === 'today' ? date('Y-m-d') : $params[0];
                    if ($value > $max) {
                        $this->addError($field, "$fieldLabel tidak boleh melebihi tanggal $max.");
                    }
                }
                break;

            case 'exact_date':
                // exact_date:today
                if ($value !== null && $value !== '') {
                    $target = $params[0] === 'today' ? date('Y-m-d') : $params[0];
                    if ($value !== $target) {
                        $this->addError($field, "$fieldLabel harus tanggal hari ini ($target).");
                    }
                }
                break;

            case 'in':
                if ($value !== null && $value !== '' && !in_array((string) $value, $params, true)) {
                    $this->addError($field, "$fieldLabel harus salah satu dari: " . implode(', ', $params) . ".");
                }
                break;

            case 'min':
                $min = (int) $params[0];
                if (is_string($value) && mb_strlen($value) < $min) {
                    $this->addError($field, "$fieldLabel minimal $min karakter.");
                } elseif (is_numeric($value) && (float) $value < $min) {
                    $this->addError($field, "$fieldLabel minimal bernilai $min.");
                }
                break;

            case 'max':
                $max = (int) $params[0];
                if (is_string($value) && mb_strlen($value) > $max) {
                    $this->addError($field, "$fieldLabel maksimal $max karakter.");
                } elseif (is_numeric($value) && (float) $value > $max) {
                    $this->addError($field, "$fieldLabel maksimal bernilai $max.");
                }
                break;

            case 'exists':
                // exists:table,column
                if ($value !== null && $value !== '') {
                    $table = $params[0];
                    $column = $params[1] ?? 'id';
                    $pdo = Database::getConnection();
                    $stmt = $pdo->prepare("SELECT 1 FROM {$table} WHERE {$column} = ? LIMIT 1");
                    $stmt->execute([$value]);
                    if (!$stmt->fetch()) {
                        $this->addError($field, "$fieldLabel yang dipilih tidak valid.");
                    }
                }
                break;

            case 'unique':
                // unique:table,column,exceptId
                if ($value !== null && $value !== '') {
                    $table = $params[0];
                    $column = $params[1] ?? 'id';
                    $exceptId = $params[2] ?? null;

                    $sql = "SELECT 1 FROM {$table} WHERE {$column} = ?";
                    $binds = [$value];
                    if ($exceptId !== null && $exceptId !== '') {
                        $sql .= " AND id != ?";
                        $binds[] = $exceptId;
                    }
                    $sql .= " LIMIT 1";

                    $pdo = Database::getConnection();
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($binds);
                    if ($stmt->fetch()) {
                        $this->addError($field, "$fieldLabel sudah digunakan.");
                    }
                }
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }
}
