<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table(key: 'user_id', keyType: 'int', timestamps: false)]
class User extends Model
{
	protected $fillable = [
		'user_email', 'user_hash', 'user_role'
	];

	use HasFactory;
}
