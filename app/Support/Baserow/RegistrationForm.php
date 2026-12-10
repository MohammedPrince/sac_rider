<?php

namespace App\Support\Baserow;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Sends a new member to the club's Baserow "Membership Registration Form" (config services.baserow).
 *
 * Uses the form's public endpoints, so no Baserow token is needed: first the photo goes to
 * /upload-file/, then the answers to /submit/ as field_<id> => value. Single-select answers are option ids.
 * If the form's fields change in Baserow, update the ids below (GET .../views/form/{slug}/submit/ lists them).
 *
 * Errors never carry the answers: medical notes, phones and the photo must not reach the logs.
 */
class RegistrationForm
{
    public const FIELD_NAME = 8976038;
    public const FIELD_EMAIL = 8976040;
    public const FIELD_PHONE = 8976041;
    public const FIELD_BIRTH_DATE = 8976042;
    public const FIELD_SKILL = 8976044;
    public const FIELD_EMERGENCY_NAME = 8976046;
    public const FIELD_EMERGENCY_PHONE = 8976047;
    public const FIELD_BLOOD_TYPE = 8976048;
    public const FIELD_MEDICAL_NOTES = 8976049;
    public const FIELD_CITY = 8976051;
    public const FIELD_ADDRESS = 8976052;
    public const FIELD_PASSPORT = 8976050;
    public const FIELD_PASSPORT_EXPIRY = 8976055;
    public const FIELD_IMAGE = 8976056;
    public const FIELD_TERMS = 8991963;

    /** Our keys => Baserow option ids. */
    public const SKILLS = ['beginner' => 6477413, 'intermediate' => 6477414, 'advanced' => 6477415, 'elite' => 6477416];
    public const BLOOD_TYPES = ['A+' => 6477440, 'A-' => 6477441, 'B+' => 6477442, 'B-' => 6477443,
        'AB+' => 6477444, 'AB-' => 6477445, 'O+' => 6477446, 'O-' => 6477447];
    public const CITIES = ['khartoum' => 6477454, 'omdurman' => 6477455, 'bahry' => 6477456];
    public const PASSPORT = ['yes' => 6477448, 'no' => 6477449];
    public const TERMS = ['en' => 6484140, 'ar' => 6484141];

    /** City names saved in tbl_riders.city. */
    public const CITY_NAMES = ['khartoum' => 'Khartoum', 'omdurman' => 'Omdurman', 'bahry' => 'Bahry'];

    /**
     * @param array{full_name: string, email: ?string, phone: string, birth_date: string, skill_level: string,
     *   emergency_name: string, emergency_phone: string, blood_type: string, medical_notes: string, city: string,
     *   address: string, has_passport: string, passport_expiry: ?string, language: string} $member
     * @throws RegistrationFormException
     */
    public function submit(array $member, UploadedFile $photo): void
    {
        $answers = [
            self::FIELD_NAME => $member['full_name'],
            self::FIELD_EMAIL => $member['email'] ?: null,
            self::FIELD_PHONE => $member['phone'],
            self::FIELD_BIRTH_DATE => $member['birth_date'],
            self::FIELD_SKILL => self::SKILLS[$member['skill_level']],
            self::FIELD_EMERGENCY_NAME => $member['emergency_name'],
            self::FIELD_EMERGENCY_PHONE => $member['emergency_phone'],
            self::FIELD_BLOOD_TYPE => self::BLOOD_TYPES[$member['blood_type']],
            self::FIELD_MEDICAL_NOTES => $member['medical_notes'],
            self::FIELD_CITY => self::CITIES[$member['city']],
            self::FIELD_ADDRESS => $member['address'],
            self::FIELD_PASSPORT => self::PASSPORT[$member['has_passport']],
            self::FIELD_PASSPORT_EXPIRY => $member['has_passport'] === 'yes' ? $member['passport_expiry'] : null,
            self::FIELD_IMAGE => [['name' => $this->uploadPhoto($photo)]],
            self::FIELD_TERMS => self::TERMS[$member['language'] === 'en' ? 'en' : 'ar'],
        ];

        $body = [];
        foreach (array_filter($answers, fn($v) => $v !== null && $v !== '') as $id => $value) {
            $body["field_{$id}"] = $value;
        }

        $this->send(fn($http) => $http->asJson()->post($this->url('submit'), $body), 'submit');
    }

    /** @return string the name Baserow gave the stored file */
    private function uploadPhoto(UploadedFile $photo): string
    {
        $response = $this->send(fn($http) => $http->attach(
            'file',
            file_get_contents($photo->getRealPath()),
            'member-photo.' . ($photo->guessExtension() ?: 'jpg'),
        )->post($this->url('upload-file')), 'upload-file');

        $name = $response->json('name');
        if (!is_string($name) || $name === '') {
            throw new RegistrationFormException('Baserow upload-file: no file name in the response');
        }

        return $name;
    }

    private function send(callable $request, string $step)
    {
        try {
            $response = $request(Http::acceptJson()->timeout(config('services.baserow.timeout')));
        } catch (ConnectionException) {
            throw new RegistrationFormException("Baserow {$step}: no connection");
        }

        if (!$response->successful()) {
            // Only the status, Baserow's error code and the names of the rejected fields: never the values.
            $detail = $response->json('detail');
            $fields = is_array($detail) ? ' [' . implode(', ', array_keys($detail)) . ']' : '';
            throw new RegistrationFormException(
                "Baserow {$step}: HTTP {$response->status()} " . ($response->json('error') ?? '') . $fields,
            );
        }

        return $response;
    }

    private function url(string $action): string
    {
        $slug = config('services.baserow.registration_form');
        if (!$slug) {
            throw new RegistrationFormException('Baserow registration form is not configured');
        }

        return rtrim(config('services.baserow.url'), '/') . "/api/database/views/form/{$slug}/{$action}/";
    }
}
