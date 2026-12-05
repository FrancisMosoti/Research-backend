<p>Hello {{ $submission->author_name }},</p>

<p>The status of your abstract, "{{ $submission->abstract_name }}", has changed.</p>

<p>Status: <strong>{{ ucfirst($submission->status) }}</strong></p>

<p>Reference number: <strong>{{ $submission->reference_number }}</strong></p>
