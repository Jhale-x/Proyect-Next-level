<?php

use App\Services\CourseGradeCalculator;
use App\Services\CourseSalonAssignmentRules;
use App\Services\EtaGradebookService;
use App\Services\PercentageDistributionService;
use App\Models\CursoActividad;
use App\Models\Nota;
use Illuminate\Validation\ValidationException;

uses(Tests\TestCase::class);

function gradeActivity(int $id, int $weight, string $name = 'Actividad'): array
{
    return ['id_curso_actividad' => $id, 'porcentaje' => $weight, 'actividad' => ['actividad' => $name]];
}

test('provisional average divides only by weights already graded', function () {
    $calculator = new CourseGradeCalculator();
    $result = $calculator->calculate(
        [gradeActivity(1, 40), gradeActivity(2, 60)],
        [['id_curso_actividad' => 1, 'nota' => '15.00']]
    );

    expect($result['estado_promedio'])->toBe(CourseGradeCalculator::PROVISIONAL)
        ->and($result['promedio'])->toBe('15.00');
});

test('an explicit zero counts as a grade and pending activities remain excluded', function () {
    $calculator = new CourseGradeCalculator();
    $result = $calculator->calculate(
        [gradeActivity(1, 25), gradeActivity(2, 75)],
        [['id_curso_actividad' => 1, 'nota' => '0.00']]
    );

    expect($result['estado_promedio'])->toBe(CourseGradeCalculator::PROVISIONAL)
        ->and($result['promedio'])->toBe('0.00')
        ->and($result['actividades_calificadas'])->toBe(1);
});

test('invalid weight totals block the result and no grades show a dash value', function () {
    $calculator = new CourseGradeCalculator();
    $invalid = $calculator->calculate([gradeActivity(1, 90)], []);
    $empty = $calculator->calculate([gradeActivity(1, 100)], []);

    expect($invalid['estado_promedio'])->toBe(CourseGradeCalculator::INVALID_PERCENTAGES)
        ->and($invalid['promedio'])->toBeNull()
        ->and($empty['estado_promedio'])->toBe(CourseGradeCalculator::NO_GRADES)
        ->and($empty['promedio'])->toBeNull();
});

test('definitive result uses half-up rounding once and ignores the calculated marker', function () {
    $calculator = new CourseGradeCalculator();
    $result = $calculator->calculate(
        [gradeActivity(1, 50), gradeActivity(2, 50), gradeActivity(3, 0, 'promedio')],
        [
            ['id_curso_actividad' => 1, 'nota' => '10.01'],
            ['id_curso_actividad' => 2, 'nota' => '10.02'],
        ]
    );

    expect($result['estado_promedio'])->toBe(CourseGradeCalculator::DEFINITIVE)
        ->and($result['promedio'])->toBe('10.02')
        ->and($result['actividades_calificables'])->toBe(2);
});

test('largest remainder uses stable ascending id for ties and preserves proportions', function () {
    $distribution = new PercentageDistributionService();

    expect($distribution->distribute(100, [3 => 1, 2 => 1, 1 => 1]))
        ->toBe([3 => 33, 2 => 33, 1 => 34])
        ->and($distribution->distribute(60, [10 => 20, 11 => 80]))
        ->toBe([10 => 12, 11 => 48]);
});

test('a course aggregate is provisional when any enrolled student has no grades', function () {
    $calculator = new CourseGradeCalculator();
    $aggregate = $calculator->aggregateStudents([
        ['promedio' => '18.00', 'estado_promedio' => CourseGradeCalculator::DEFINITIVE],
        ['promedio' => null, 'estado_promedio' => CourseGradeCalculator::NO_GRADES],
    ]);

    expect($aggregate['estado_promedio'])->toBe(CourseGradeCalculator::PROVISIONAL)
        ->and($aggregate['promedio'])->toBe('18.00');
});

test('largest remainder divides equally when all previous weights are zero', function () {
    expect(app(PercentageDistributionService::class)->distribute(100, [7 => 0, 3 => 0, 5 => 0]))
        ->toBe([7 => 33, 3 => 34, 5 => 33]);
});

test('course activity and note model keys and relations match the migrated schema', function () {
    $courseActivity = new CursoActividad();
    $activityRelation = $courseActivity->actividad();
    $note = new Nota();
    $studentRelation = $note->alumno();
    $courseActivityRelation = $note->cursoActividad();

    expect($courseActivity->getKeyName())->toBe('id_curso_actividad')
        ->and($activityRelation->getForeignKeyName())->toBe('id_actividad')
        ->and($activityRelation->getOwnerKeyName())->toBe('id_actividad')
        ->and($note->getKeyName())->toBe('id_nota')
        ->and($studentRelation->getForeignKeyName())->toBe('id_alumno')
        ->and($studentRelation->getOwnerKeyName())->toBe('id_alumno')
        ->and($courseActivityRelation->getForeignKeyName())->toBe('id_curso_actividad')
        ->and($courseActivityRelation->getOwnerKeyName())->toBe('id_curso_actividad');
});

test('null course percentage falls back to the base activity percentage and blocks if both are invalid', function () {
    $calculator = new CourseGradeCalculator();
    $activities = [
        ['id_curso_actividad' => 1, 'porcentaje' => null, 'porcentaje_base' => 40, 'actividad' => ['actividad' => 'Tarea']],
        ['id_curso_actividad' => 2, 'porcentaje' => null, 'porcentaje_base' => 60, 'actividad' => ['actividad' => 'Examen']],
    ];
    $result = $calculator->calculate($activities, [
        ['id_curso_actividad' => 1, 'nota' => 15],
        ['id_curso_actividad' => 2, 'nota' => 17],
    ]);
    $invalid = $calculator->calculate([
        ['id_curso_actividad' => 1, 'porcentaje' => null, 'porcentaje_base' => null, 'actividad' => ['actividad' => 'Tarea']],
    ], []);

    expect($calculator->effectivePercentage($activities[0]))->toBe(40)
        ->and($result['estado_promedio'])->toBe(CourseGradeCalculator::DEFINITIVE)
        ->and($result['promedio'])->toBe('16.20')
        ->and($invalid['estado_promedio'])->toBe(CourseGradeCalculator::INVALID_PERCENTAGES)
        ->and($invalid['promedio'])->toBeNull();
});

test('batch note validation accepts zero and blank deletes and rejects duplicate or out of range notes', function () {
    $gradebook = new EtaGradebookService(new CourseGradeCalculator());
    $normalized = $gradebook->validateBatchEntries([
        ['alumno_id' => '4', 'curso_actividad_id' => '9', 'nota' => '0'],
        ['alumno_id' => 4, 'curso_actividad_id' => 10, 'nota' => ''],
    ]);

    expect($normalized[0]['nota'])->toBe('0')
        ->and($normalized[1]['nota'])->toBeNull()
        ->and(fn () => $gradebook->validateBatchEntries([
            ['alumno_id' => 4, 'curso_actividad_id' => 9, 'nota' => '20.01'],
        ]))->toThrow(ValidationException::class)
        ->and(fn () => $gradebook->validateBatchEntries([
            ['alumno_id' => 4, 'curso_actividad_id' => 9, 'nota' => 10],
            ['alumno_id' => 4, 'curso_actividad_id' => 9, 'nota' => 12],
        ]))->toThrow(ValidationException::class);
});

test('salon assignment rules allow teacher and auxiliary roles and reject unlinked salons', function () {
    $rules = new CourseSalonAssignmentRules();
    $rules->assertAssignableRole('docente');
    $rules->assertAssignableRole(' AUXILIAR ');
    $rules->assertSalonsBelongToCourse([2, 3], collect([2, 3]));

    expect(fn () => $rules->assertAssignableRole('alumno'))->toThrow(ValidationException::class)
        ->and(fn () => $rules->assertSalonsBelongToCourse([2, 4], [2, 3]))->toThrow(ValidationException::class);
});
