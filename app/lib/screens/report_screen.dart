import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../api/civic_sauti_api.dart';
import '../models/civic_sauti_models.dart';
import '../main.dart';

class ReportScreen extends StatefulWidget {
  const ReportScreen({
    required this.api,
    required this.user,
    required this.categories,
    required this.categoriesLoading,
    required this.onReloadCategories,
    required this.onSubmitted,
    super.key,
  });

  final CivicSautiApi api;
  final CivicSautiUser? user;
  final List<String> categories;
  final bool categoriesLoading;
  final Future<void> Function() onReloadCategories;
  final VoidCallback onSubmitted;

  @override
  State<ReportScreen> createState() => _ReportScreenState();
}

class _ReportScreenState extends State<ReportScreen> {
  static const _maxFiles = 5;
  static const _maxFileBytes = 20 * 1024 * 1024;
  static const _extensions = [
    'jpg',
    'jpeg',
    'png',
    'pdf',
    'mp4',
    'webm',
    'mp3',
    'm4a',
    'wav',
  ];

  final _formKey = GlobalKey<FormState>();
  final _title = TextEditingController();
  final _description = TextEditingController();
  final _region = TextEditingController();
  String? _category;
  bool _anonymous = true;
  bool _publicationRequested = false;
  bool _submitting = false;
  List<EvidenceFile> _evidence = [];
  String? _formError;

  @override
  void didUpdateWidget(covariant ReportScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.categories.isNotEmpty &&
        !widget.categories.contains(_category)) {
      _category = widget.categories.first;
    }
  }

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    _region.dispose();
    super.dispose();
  }

  Future<void> _pickEvidence() async {
    try {
      final result = await FilePicker.pickFiles(
        type: FileType.custom,
        allowedExtensions: _extensions,
      );
      if (result.isEmpty || !mounted) return;
      if (_evidence.length + result.length > _maxFiles) {
        setState(
          () => _formError = 'Choose no more than $_maxFiles evidence files.',
        );
        return;
      }
      final fileSizes = await Future.wait(result.map((file) => file.length()));
      final tooLargeIndex = fileSizes.indexWhere(
        (size) => size == null || size > _maxFileBytes,
      );
      if (tooLargeIndex >= 0) {
        setState(
          () => _formError =
              '${result[tooLargeIndex].name} is too large or could not be read. Each file must be 20 MB or less.',
        );
        return;
      }
      setState(() {
        _formError = null;
        _evidence = [
          ..._evidence,
          for (var index = 0; index < result.length; index++)
            EvidenceFile(file: result[index], sizeBytes: fileSizes[index]!),
        ];
      });
    } on Object catch (error) {
      if (mounted) {
        setState(() => _formError = 'Could not open the file picker: $error');
      }
    }
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    if (!_formKey.currentState!.validate()) return;
    if (_category == null) {
      setState(
        () => _formError = 'Report categories are not available. Please retry.',
      );
      return;
    }
    if (!_anonymous && widget.user == null) {
      setState(
        () => _formError = 'Sign in before linking a report to your account.',
      );
      return;
    }

    setState(() {
      _submitting = true;
      _formError = null;
    });
    try {
      final receipt = await widget.api.submitReport(
        title: _title.text.trim(),
        category: _category!,
        description: _description.text.trim(),
        region: _region.text,
        requestPublication: _publicationRequested,
        anonymous: _anonymous,
        evidence: _evidence,
      );
      if (!mounted) return;
      await _showReceipt(receipt);
      if (!mounted) return;
      widget.onSubmitted();
      _formKey.currentState!.reset();
      _title.clear();
      _description.clear();
      _region.clear();
      setState(() {
        _evidence = [];
        _publicationRequested = false;
        _anonymous = true;
        _category = widget.categories.isEmpty ? null : widget.categories.first;
      });
    } on Object catch (error) {
      if (!mounted) return;
      setState(() => _formError = _describeError(error));
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  String _describeError(Object error) {
    if (error is ApiException && error.errors.isNotEmpty) {
      return error.errors.values.expand((messages) => messages).join('\n');
    }
    if (error is ApiException) return error.message;
    return 'Could not submit the report. Check your connection and try again. $error';
  }

  Future<void> _showReceipt(AnonymousReportReceipt receipt) {
    return showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (context) => AlertDialog(
        icon: const Icon(
          Icons.check_circle,
          color: CivicSautiApp.brandGreen,
          size: 38,
        ),
        title: const Text('Report submitted'),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              const Text(
                'Save these details now. The private tracking code is shown only once.',
                style: TextStyle(height: 1.4),
              ),
              const SizedBox(height: 16),
              const Text(
                'Report reference',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
              SelectableText(receipt.reference),
              const SizedBox(height: 12),
              const Text(
                'Private tracking code',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
              SelectableText(receipt.trackingCode),
              const SizedBox(height: 12),
              Text('Status: ${receipt.status}'),
              if (receipt.evidenceCount > 0)
                Text(
                  '${receipt.evidenceCount} evidence file(s) securely received.',
                ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () async {
              await Clipboard.setData(
                ClipboardData(
                  text: '${receipt.reference}\n${receipt.trackingCode}',
                ),
              );
              if (context.mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text(
                      'Tracking details copied. Store them privately.',
                    ),
                  ),
                );
              }
            },
            child: const Text('Copy details'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Done'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(18),
      children: [
        Text(
          'Report an issue',
          style: Theme.of(context).textTheme.headlineSmall?.copyWith(
            color: const Color(0xFF152537),
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 6),
        const Text(
          'Provide clear details. Your submission is private and is not published automatically.',
          style: TextStyle(color: Color(0xFF647487), height: 1.4),
        ),
        const SizedBox(height: 16),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Form(
              key: _formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  TextFormField(
                    controller: _title,
                    maxLength: 120,
                    textCapitalization: TextCapitalization.sentences,
                    decoration: const InputDecoration(
                      labelText: 'Report title',
                      hintText: 'Briefly describe the issue',
                      counterText: '',
                    ),
                    validator: (value) {
                      final text = value?.trim() ?? '';
                      if (text.length < 5) {
                        return 'Enter at least 5 characters.';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 14),
                  DropdownButtonFormField<String>(
                    initialValue: _category,
                    decoration: const InputDecoration(labelText: 'Category'),
                    items: widget.categories
                        .map(
                          (category) => DropdownMenuItem(
                            value: category,
                            child: Text(
                              category,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        )
                        .toList(),
                    onChanged: widget.categories.isEmpty
                        ? null
                        : (category) => setState(() => _category = category),
                    validator: (value) =>
                        value == null ? 'Select a report category.' : null,
                  ),
                  if (widget.categoriesLoading)
                    const Padding(
                      padding: EdgeInsets.only(top: 8),
                      child: LinearProgressIndicator(),
                    )
                  else if (widget.categories.isEmpty)
                    Align(
                      alignment: Alignment.centerLeft,
                      child: TextButton.icon(
                        onPressed: widget.onReloadCategories,
                        icon: const Icon(Icons.refresh),
                        label: const Text('Reload categories'),
                      ),
                    ),
                  const SizedBox(height: 14),
                  TextFormField(
                    controller: _description,
                    minLines: 5,
                    maxLines: 8,
                    maxLength: 10000,
                    textCapitalization: TextCapitalization.sentences,
                    decoration: const InputDecoration(
                      labelText: 'What happened?',
                      hintText:
                          'Include relevant details, dates, and locations.',
                      alignLabelWithHint: true,
                    ),
                    validator: (value) {
                      if ((value?.trim().length ?? 0) < 30) {
                        return 'Please provide at least 30 characters.';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 14),
                  TextFormField(
                    controller: _region,
                    maxLength: 120,
                    decoration: const InputDecoration(
                      labelText: 'Location or region (optional)',
                      counterText: '',
                    ),
                  ),
                  const SizedBox(height: 8),
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    value: _anonymous,
                    onChanged: widget.user == null
                        ? null
                        : (value) => setState(() => _anonymous = value),
                    title: const Text('Submit anonymously'),
                    subtitle: Text(
                      widget.user == null
                          ? 'Anonymous submission is available without signing in.'
                          : 'When enabled, this report is not linked to your account.',
                    ),
                  ),
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    value: _publicationRequested,
                    onChanged: (value) =>
                        setState(() => _publicationRequested = value),
                    title: const Text('Request a redacted public summary'),
                    subtitle: const Text(
                      'This is a request only; details are never published automatically.',
                    ),
                  ),
                  const SizedBox(height: 8),
                  OutlinedButton.icon(
                    onPressed: _submitting ? null : _pickEvidence,
                    icon: const Icon(Icons.attach_file),
                    label: Text(
                      'Add evidence (${_evidence.length}/$_maxFiles)',
                    ),
                  ),
                  for (var index = 0; index < _evidence.length; index++)
                    ListTile(
                      dense: true,
                      contentPadding: EdgeInsets.zero,
                      leading: const Icon(Icons.insert_drive_file_outlined),
                      title: Text(
                        _evidence[index].file.name,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      subtitle: Text(
                        '${(_evidence[index].sizeBytes / (1024 * 1024)).toStringAsFixed(1)} MB',
                      ),
                      trailing: IconButton(
                        tooltip: 'Remove ${_evidence[index].file.name}',
                        onPressed: _submitting
                            ? null
                            : () => setState(() => _evidence.removeAt(index)),
                        icon: const Icon(Icons.close),
                      ),
                    ),
                  if (_formError != null) ...[
                    const SizedBox(height: 10),
                    Semantics(
                      liveRegion: true,
                      child: Text(
                        _formError!,
                        style: TextStyle(
                          color: Theme.of(context).colorScheme.error,
                        ),
                      ),
                    ),
                  ],
                  const SizedBox(height: 16),
                  FilledButton.icon(
                    onPressed: _submitting ? null : _submit,
                    icon: _submitting
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Icon(Icons.send_outlined),
                    label: Text(
                      _submitting ? 'Submitting…' : 'Submit report securely',
                    ),
                    style: FilledButton.styleFrom(
                      backgroundColor: CivicSautiApp.brandGreen,
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                  ),
                  const SizedBox(height: 10),
                  const Text(
                    'Attachments are held in private storage and are not publicly accessible.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12, color: Color(0xFF647487)),
                  ),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }
}
