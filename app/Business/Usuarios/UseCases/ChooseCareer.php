<?php

namespace App\Business\Usuarios\UseCases;

use App\Business\Usuarios\Contracts\FacultyRepository;
use App\Business\Usuarios\Contracts\UserProfileRepository;
use App\Business\Usuarios\DTO\CareerOption;
use App\Business\Usuarios\Exceptions\AcademicDataAlreadyCompleted;
use App\Business\Usuarios\Exceptions\InvalidProfileData;
use App\Business\Usuarios\Exceptions\ProfileNotFound;

/**
 * (+) CU31: quien registró su facultad antes de que existieran carreras
 * elige su carrera UNA sola vez (debe ser de su facultad y estar activa).
 */
final class ChooseCareer
{
    public function __construct(
        private readonly UserProfileRepository $profiles,
        private readonly FacultyRepository $faculties,
    ) {
    }

    /** @return list<CareerOption> carreras que puede elegir (vacío si ya tiene o no aplica) */
    public function options(string $userId): array
    {
        $profile = $this->profiles->find($userId);

        if ($profile === null || $profile->faculty === null || $profile->careerId !== null) {
            return [];
        }

        return $this->faculties->careers($profile->faculty);
    }

    public function execute(string $userId, string $careerId): void
    {
        $profile = $this->profiles->find($userId)
            ?? throw new ProfileNotFound('The user profile does not exist.');

        if ($profile->faculty === null) {
            throw new InvalidProfileData('Register the faculty first.');
        }

        if ($profile->careerId !== null) {
            throw new AcademicDataAlreadyCompleted('The career can only be registered once.');
        }

        if (! $this->faculties->careerBelongsTo(trim($careerId), $profile->faculty)) {
            throw new CareerNotFound('The selected career does not belong to the faculty.');
        }

        if (! $this->profiles->setCareerIfEmpty($userId, trim($careerId))) {
            throw new AcademicDataAlreadyCompleted('The career can only be registered once.');
        }
    }
}
