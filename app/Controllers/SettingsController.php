<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Flash;
use App\Models\AuditLogModel;
use App\Models\SettingsModel;
use App\Services\DatabaseTransaction;
use PDOException;

final class SettingsController extends Controller
{
    private SettingsModel $settings;
    private AuditLogModel $auditLogs;

    public function __construct()
    {
        $this->settings = new SettingsModel();
        $this->auditLogs = new AuditLogModel();
    }

    public function index(): void
    {
        $this->render('settings/index', [
            'title' => 'System settings',
            'settings' => $this->settings->all(),
        ]);
    }

    public function createForm(): void
    {
        $this->form(null, ['setting_key' => '', 'setting_value' => '', 'setting_type' => 'string'], []);
    }

    public function editForm(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $setting = $id !== false && $id !== null && $id > 0 ? $this->settings->find($id) : null;
        if ($setting === null) {
            Flash::add('warning', 'The requested setting was not found.');
            $this->redirect('settings');
        }
        $this->form($setting, $setting, []);
    }

    public function create(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('settings/create');
        }
        $input = $this->postedInput();
        try {
            [$key, $value, $type] = $this->validated($input);
            DatabaseTransaction::run(Database::connection(), function () use ($key, $value, $type): void {
                $id = $this->settings->create($key, $value, $type, $this->actorId());
                $this->auditLogs->record(
                    $this->actorId(),
                    'setting_created',
                    'setting',
                    $id,
                    null,
                    ['setting_key' => $key, 'setting_type' => $type]
                );
            });
            Flash::add('success', 'System setting created.');
            $this->redirect('settings');
        } catch (\InvalidArgumentException $exception) {
            $this->form(null, $input, [$exception->getMessage()]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $this->form(null, $input, ['That setting key already exists.']);
        }
    }

    public function update(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('settings');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $setting = $id !== false && $id !== null && $id > 0 ? $this->settings->find($id) : null;
        if ($setting === null) {
            Flash::add('warning', 'The requested setting was not found.');
            $this->redirect('settings');
        }
        $input = $this->postedInput();
        try {
            [$key, $value, $type] = $this->validated($input);
            if ($key !== $setting['setting_key']) {
                throw new \InvalidArgumentException('A setting key cannot be changed after creation.');
            }
            DatabaseTransaction::run(Database::connection(), function () use ($id, $setting, $value, $type): void {
                $this->settings->update($id, $value, $type, $this->actorId());
                $this->auditLogs->record(
                    $this->actorId(),
                    'setting_updated',
                    'setting',
                    $id,
                    ['setting_key' => $setting['setting_key'], 'setting_type' => $setting['setting_type']],
                    ['setting_key' => $setting['setting_key'], 'setting_type' => $type]
                );
            });
            Flash::add('success', 'System setting updated.');
            $this->redirect('settings');
        } catch (\InvalidArgumentException $exception) {
            $this->form($setting, $input, [$exception->getMessage()]);
        }
    }

    private function postedInput(): array
    {
        return [
            'setting_key' => $_POST['setting_key'] ?? '',
            'setting_value' => $_POST['setting_value'] ?? '',
            'setting_type' => $_POST['setting_type'] ?? '',
        ];
    }

    private function validated(array $input): array
    {
        foreach (['setting_key', 'setting_value', 'setting_type'] as $field) {
            if (!is_string($input[$field])) {
                throw new \InvalidArgumentException('All setting fields must contain text values.');
            }
        }
        $key = trim($input['setting_key']);
        if (!preg_match('/^[a-z][a-z0-9._-]{0,99}$/D', $key)) {
            throw new \InvalidArgumentException('Setting keys must start with a lowercase letter and contain only lowercase letters, digits, dots, underscores, or hyphens.');
        }
        if (preg_match('/password|secret|token|credential|private|api[-_]?key/i', $key)) {
            throw new \InvalidArgumentException('Credentials and secrets must be kept in environment configuration, not system settings.');
        }
        $type = $input['setting_type'];
        if (!in_array($type, ['string', 'integer', 'boolean', 'json'], true)) {
            throw new \InvalidArgumentException('Choose a supported setting type.');
        }
        $value = trim($input['setting_value']);
        if (mb_strlen($value, 'UTF-8') > 10000) {
            throw new \InvalidArgumentException('Setting values must be 10,000 characters or fewer.');
        }

        if ($type === 'integer' && filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new \InvalidArgumentException('Integer settings must contain a valid whole number.');
        }
        if ($type === 'boolean') {
            if (!in_array(strtolower($value), ['true', 'false', '1', '0'], true)) {
                throw new \InvalidArgumentException('Boolean settings must be true, false, 1, or 0.');
            }
            $value = in_array(strtolower($value), ['true', '1'], true) ? 'true' : 'false';
        }
        if ($type === 'json') {
            try {
                $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
                $value = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                throw new \InvalidArgumentException('JSON settings must contain valid JSON.');
            }
        }
        return [$key, $value, $type];
    }

    private function form(?array $setting, array $input, array $errors): void
    {
        $this->render('settings/form', [
            'title' => $setting === null ? 'Create system setting' : 'Edit system setting',
            'setting' => $setting,
            'input' => $input,
            'errors' => $errors,
        ]);
    }

    private function validCsrf(): bool
    {
        if (Csrf::validate($_POST['_csrf'] ?? null)) {
            return true;
        }
        Flash::add('danger', 'The form expired. Please try again.');
        return false;
    }

    private function actorId(): int
    {
        return (int) $_SESSION['user_id'];
    }
}
