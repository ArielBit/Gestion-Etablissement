<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class SuiviDisciplinaire
 * 
 * @property int $id_suivi
 * @property int $educateurs
 * @property int $apprenants_id
 * @property string|null $description
 * @property int|null $niveau
 * @property string|null $sanction
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $deleted_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_by
 * 
 * @property Apprenant $apprenant
 * @property EducateursScolaritesniveaux $educateurs_scolaritesniveaux
 *
 * @package App\Models
 */
class SuiviDisciplinaire extends Model
{
	//use SoftDeletes;
	protected $table = 'suivi_disciplinaire';
	protected $primaryKey = 'id_suivi';

	protected $casts = [
		'educateurs' => 'int',
		'apprenants_id' => 'int',
		'niveau' => 'int',
		'created_by' => 'int',
		'updated_by' => 'int',
		'deleted_by' => 'int'
	];

	protected $fillable = [
		'educateurs',
		'apprenants_id',
		'description',
		'niveau',
		'sanction',
		'created_by',
		'updated_by',
		'deleted_by'
	];

	public function apprenant()
	{
		return $this->belongsTo(Apprenant::class, 'apprenants_id','id_apprenants');
	}

	public function educateurs_scolaritesniveaux()
	{
		return $this->belongsTo(EducateursScolaritesniveaux::class, 'educateurs');
	}
}
