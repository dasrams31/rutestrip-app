<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One participant's run of the app prototype usability test: six tasks plus the SUS questionnaire. */
class UsabilityTest extends Model
{
    public const RESULTS = ['berhasil', 'dibantu', 'gagal'];

    public const EXPERIENCE = ['pemula', 'rutin'];

    protected $fillable = [
        'respondent_name', 'age', 'experience', 'name_consent', 'tasks', 'offline_answer',
        'q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10',
        'score', 'notes', 'submitted_at',
    ];

    protected $casts = [
        'name_consent' => 'boolean',
        'tasks' => 'array',
        'score' => 'float',
        'submitted_at' => 'datetime',
    ];

    /** Tasks read to the participant, with the prototype flow each one starts from. */
    public static function tasks(): array
    {
        $proto = 'https://www.figma.com/proto/nsC8LtDr7koMfw03CPXCiF/?scaling=scale-down&node-id=';
        $flow = fn (string $id) => $proto . str_replace(':', '-', $id) . '&starting-point-node-id=' . urlencode($id);

        return [
            't1' => ['flow' => 1, 'url' => $flow('61:6799'), 'text' => 'Ini pendakian pertamamu. Cari jalur yang landai untuk pemula, lalu pastikan jalurnya bisa dibuka tanpa sinyal.'],
            't2' => ['flow' => 1, 'url' => $flow('61:6799'), 'text' => 'Kamu ingin tahu keadaan cuaca di jalur ini sebelum berangkat. Di mana kamu melihatnya?'],
            't3' => ['flow' => 2, 'url' => $flow('61:7520'), 'text' => 'Mulai rekam pendakianmu, tandai sumber air yang kamu lewati, lalu akhiri dan simpan rekamannya.'],
            't4' => ['flow' => 2, 'url' => $flow('61:7520'), 'text' => 'Kamu ingin ibumu bisa melihat posisimu selama mendaki.'],
            't5' => ['flow' => 3, 'url' => $flow('61:7668'), 'text' => 'Rombonganmu terpisah saat kabut dan kamu butuh bantuan sekarang.'],
            't6' => ['flow' => 4, 'url' => $flow('61:8006'), 'text' => 'Bagikan cerita pendakianmu ke linimasa dengan satu kalimat.'],
        ];
    }

    /** SUS statements in the Indonesian adaptation by Sharfina and Santoso (2016). */
    public static function susStatements(): array
    {
        return [
            1 => 'Saya berpikir akan menggunakan sistem ini lagi.',
            2 => 'Saya merasa sistem ini rumit untuk digunakan.',
            3 => 'Saya merasa sistem ini mudah digunakan.',
            4 => 'Saya membutuhkan bantuan dari orang lain atau teknisi dalam menggunakan sistem ini.',
            5 => 'Saya merasa fitur-fitur sistem ini berjalan dengan semestinya.',
            6 => 'Saya merasa ada banyak hal yang tidak konsisten (tidak serasi) pada sistem ini.',
            7 => 'Saya merasa orang lain akan memahami cara menggunakan sistem ini dengan cepat.',
            8 => 'Saya merasa sistem ini membingungkan.',
            9 => 'Saya merasa tidak ada hambatan dalam menggunakan sistem ini.',
            10 => 'Saya perlu membiasakan diri terlebih dahulu sebelum menggunakan sistem ini.',
        ];
    }
}
