<?php

namespace App\Http\Controllers;

use App\Services\AiModelService;

class AiModelController extends Controller
{
    public function selectable(AiModelService $models): array
    {
        return [
            'models' => $models->selectableModels(),
        ];
    }
}
