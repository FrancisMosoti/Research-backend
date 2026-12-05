<?php

namespace Tests\Feature;

use App\Models\AbstractSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Mail\AbstractSubmissionReceivedMail;
use Tests\TestCase;

class AbstractSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_submission_returns_field_specific_errors(): void
    {
        $response = $this->postJson('/api/abstract-submissions', [
            'abstract_name' => '',
            'author_email' => 'not-an-email',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'abstract_name',
                    'author_name',
                    'author_email',
                    'author_phone',
                    'author_country',
                    'institution',
                    'city',
                    'category',
                    'abstract_summary',
                ],
            ])
            ->assertJsonMissingPath('errors.document');
    }

    public function test_valid_submission_stores_document_and_returns_submission(): void
    {
        Storage::fake('public');
        Mail::fake();

        $response = $this->post('/api/abstract-submissions', [
            'abstract_name' => 'Research abstract',
            'author_name' => 'Alex Example',
            'author_email' => 'alex@example.com',
            'author_phone' => '+1234567890',
            'author_country' => 'Exampleland',
            'institution' => 'Example University',
            'city' => 'Example City',
            'category' => 'Health Sciences',
            'abstract_summary' => 'A summary of the research.',
            'document' => UploadedFile::fake()->create('abstract.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.abstract_name', 'Research abstract')
            ->assertJsonPath('data.institution', 'Example University')
            ->assertJsonPath('data.city', 'Example City')
            ->assertJsonPath('data.category', 'Health Sciences');

        $submission = AbstractSubmission::firstOrFail();
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{8}$/', $submission->reference_number);
        $response->assertJsonPath('data.reference_number', $submission->reference_number);
        Storage::disk('public')->assertExists($submission->document_path);

        Mail::assertSent(AbstractSubmissionReceivedMail::class, function (AbstractSubmissionReceivedMail $mail) use ($submission) {
            return $mail->hasTo($submission->author_email)
                && $mail->submission->reference_number === $submission->reference_number;
        });
    }

    public function test_submission_without_document_is_saved_with_null_document_path(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/abstract-submissions', [
            'abstract_name' => 'Research abstract',
            'author_name' => 'Alex Example',
            'author_email' => 'alex@example.com',
            'author_phone' => '+1234567890',
            'author_country' => 'Exampleland',
            'institution' => 'Example University',
            'city' => 'Example City',
            'category' => 'Health Sciences',
            'abstract_summary' => 'A summary of the research.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.document_path', null);

        $this->assertNull(AbstractSubmission::firstOrFail()->document_path);
    }
}
