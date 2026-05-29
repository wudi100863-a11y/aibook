<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['admin_id', 'user_id', 'novel_project_id', 'auditable_type', 'auditable_id', 'action', 'reason'])]
class ContentAudit extends Model
{
}
