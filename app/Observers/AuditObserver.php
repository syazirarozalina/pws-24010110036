<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;

class AuditObserver
{
    private const EXCLUDED = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function created(Model $model): void
    {
        $changes = [];
        foreach ($this->filterAttributes($model->getAttributes()) as $key => $val) {
            $changes[$key] = ['old' => null, 'new' => $val];
        }

        $this->writeLog($this->entity($model) . '.created', $model->getKey(), $changes);
    }

    public function updated(Model $model): void
    {
        $dirty = $this->filterAttributes($model->getChanges());
        if ($dirty === []) {
            return;
        }

        $changes = [];
        foreach ($dirty as $key => $newVal) {
            $changes[$key] = [
                'old' => $model->getOriginal($key),
                'new' => $newVal,
            ];
        }

        $this->writeLog($this->entity($model) . '.updated', $model->getKey(), $changes);
    }

    public function deleted(Model $model): void
    {
        $changes = [];
        foreach ($this->filterAttributes($model->getOriginal()) as $key => $oldVal) {
            $changes[$key] = ['old' => $oldVal, 'new' => null];
        }

        $this->writeLog($this->entity($model) . '.deleted', $model->getKey(), $changes);
    }

    public function restored(Model $model): void
    {
        $changes = [];
        foreach ($this->filterAttributes($model->getAttributes()) as $key => $val) {
            $changes[$key] = ['old' => null, 'new' => $val];
        }

        $this->writeLog($this->entity($model) . '.restored', $model->getKey(), $changes);
    }

    private function entity(Model $model): string
    {
        return strtolower(class_basename($model));
    }

    private function filterAttributes(array $attributes): array
    {
        return array_diff_key($attributes, array_flip(self::EXCLUDED));
    }

    private function writeLog(string $message, mixed $id, array $changes): void
    {
        $channel = Log::channel('audit');
        foreach ($channel->getLogger()->getHandlers() as $handler) {
            if (method_exists($handler, 'setFormatter')) {
                $handler->setFormatter(new JsonFormatter());
            }
        }

        $channel->info($message, [
            'user_id' => auth('api')->id(),
            'id' => $id,
            'changes' => $changes,
        ]);
    }
}