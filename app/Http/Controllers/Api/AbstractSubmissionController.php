<?php

namespace App\Http\Controllers\Api;

use App\Mail\AbstractSubmissionReceivedMail;
use App\Mail\AbstractSubmissionStatusUpdatedMail;
use App\Http\Controllers\Controller;
use App\Models\AbstractSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AbstractSubmissionController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'abstract_name' => 'required|string|max:255',
            'author_name' => 'required|string|max:255',
            'author_email' => 'required|email',
            'author_phone' => 'required|string|max:50',
            'author_country' => 'required|string|max:100',
            'institution' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'abstract_summary' => 'required|string',
            'document' => 'nullable|mimes:pdf,doc,docx|max:10240'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $filePath = $request->hasFile('document')
            ? $request->file('document')->store('abstracts', 'public')
            : null;

        $submission = AbstractSubmission::create([
            'abstract_name' => $request->input('abstract_name'),
            'author_name' => $request->input('author_name'),
            'author_email' => $request->input('author_email'),
            'author_phone' => $request->input('author_phone'),
            'author_country' => $request->input('author_country'),
            'institution' => $request->input('institution'),
            'city' => $request->input('city'),
            'category' => $request->input('category'),
            'abstract_summary' => $request->input('abstract_summary'),
            'document_path' => $filePath,
            'reference_number' => $this->generateReferenceNumber(),
        ]);

        Mail::to($submission->author_email)
            ->send(new AbstractSubmissionReceivedMail($submission));

        return response()->json([
            'success' => true,
            'message' => 'Abstract submitted successfully',
            'data' => $submission
        ], 201);

    }

    private function generateReferenceNumber(): string
    {
        do {
            $referenceNumber = Str::upper(Str::random(8));
        } while (AbstractSubmission::query()
            ->where('reference_number', $referenceNumber)
            ->exists());

        return $referenceNumber;
    }

    public function index()
    {
        return response()->json(
            AbstractSubmission::latest()->get()
        );
    }

    public function updateStatus(Request $request, $id)
    {
        $submission = AbstractSubmission::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:pending,approved,rejected'
        ]);

        if ($submission->status !== $validated['status']) {
            $submission->update([
                'status' => $validated['status'],
            ]);

            Mail::to($submission->author_email)
                ->send(new AbstractSubmissionStatusUpdatedMail($submission));
        }

        return response()->json([
            'message' => 'Status updated'
        ]);
    }

     public function destroy($id)
    {
        $submission = AbstractSubmission::findOrFail($id);

        Storage::disk('public')
            ->delete($submission->document_path);

        $submission->delete();

        return response()->json([
            'message' => 'Submission deleted'
        ]);
    }

    public function show($id)
    {
        return AbstractSubmission::findOrFail($id);
    }
}
