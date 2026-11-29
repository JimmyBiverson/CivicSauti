import 'package:flutter/material.dart';

import '../api/civic_sauti_api.dart';
import '../main.dart';
import '../models/civic_sauti_models.dart';

class TrackReportScreen extends StatefulWidget {
  const TrackReportScreen({required this.api, super.key});

  final CivicSautiApi api;

  @override
  State<TrackReportScreen> createState() => _TrackReportScreenState();
}

class _TrackReportScreenState extends State<TrackReportScreen> {
  final _formKey = GlobalKey<FormState>();
  final _reference = TextEditingController();
  final _trackingCode = TextEditingController();
  TrackedReport? _report;
  bool _loading = false;
  String? _error;

  @override
  void dispose() {
    _reference.dispose();
    _trackingCode.dispose();
    super.dispose();
  }

  Future<void> _lookup() async {
    FocusScope.of(context).unfocus();
    if (!_formKey.currentState!.validate()) return;
    setState(() {
      _loading = true;
      _error = null;
      _report = null;
    });
    try {
      final report = await widget.api.trackAnonymousReport(
        reference: _reference.text.trim(),
        trackingCode: _trackingCode.text.trim(),
      );
      if (mounted) setState(() => _report = report);
    } on Object catch (error) {
      if (mounted) {
        setState(
          () => _error = error is ApiException
              ? error.message
              : 'Could not reach CivicSauti. Check your connection and try again. $error',
        );
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(18),
      children: [
        Text(
          'Track a report',
          style: Theme.of(context).textTheme.headlineSmall?.copyWith(
            color: const Color(0xFF152537),
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 6),
        const Text(
          'Enter the reference and private tracking code from your receipt.',
          style: TextStyle(color: Color(0xFF647487)),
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
                    controller: _reference,
                    textCapitalization: TextCapitalization.characters,
                    decoration: const InputDecoration(
                      labelText: 'Report reference',
                    ),
                    validator: (value) => (value?.trim().length ?? 0) < 8
                        ? 'Enter a valid report reference.'
                        : null,
                  ),
                  const SizedBox(height: 14),
                  TextFormField(
                    controller: _trackingCode,
                    autocorrect: false,
                    decoration: const InputDecoration(
                      labelText: 'Private tracking code',
                    ),
                    validator: (value) => (value?.trim().length ?? 0) < 32
                        ? 'Enter the private code from your receipt.'
                        : null,
                  ),
                  if (_error != null) ...[
                    const SizedBox(height: 12),
                    Semantics(
                      liveRegion: true,
                      child: Text(
                        _error!,
                        style: TextStyle(
                          color: Theme.of(context).colorScheme.error,
                        ),
                      ),
                    ),
                  ],
                  const SizedBox(height: 16),
                  FilledButton.icon(
                    onPressed: _loading ? null : _lookup,
                    icon: _loading
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Icon(Icons.search),
                    label: Text(_loading ? 'Checking…' : 'Check status'),
                  ),
                ],
              ),
            ),
          ),
        ),
        if (_report case final report?) ...[
          const SizedBox(height: 16),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(
                        Icons.fact_check_outlined,
                        color: CivicSautiApp.brandGreen,
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          report.reference,
                          style: Theme.of(context).textTheme.titleMedium
                              ?.copyWith(fontWeight: FontWeight.w700),
                        ),
                      ),
                      Chip(label: Text(report.status.replaceAll('_', ' '))),
                    ],
                  ),
                  const Divider(height: 24),
                  Text(
                    report.title,
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  const SizedBox(height: 5),
                  Text(
                    report.category,
                    style: const TextStyle(color: Color(0xFF647487)),
                  ),
                  const SizedBox(height: 14),
                  Text(report.description, style: const TextStyle(height: 1.5)),
                  const SizedBox(height: 14),
                  Text(
                    '${report.evidenceCount} evidence file(s) received',
                    style: const TextStyle(color: Color(0xFF647487)),
                  ),
                  if (report.statusHistory.isNotEmpty) ...[
                    const Divider(height: 24),
                    Text(
                      'Progress history',
                      style: Theme.of(context).textTheme.titleSmall?.copyWith(
                            fontWeight: FontWeight.w700,
                          ),
                    ),
                    const SizedBox(height: 10),
                    for (final event in report.statusHistory)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 9),
                        child: Row(
                          children: [
                            const Icon(
                              Icons.circle,
                              size: 8,
                              color: CivicSautiApp.brandGreen,
                            ),
                            const SizedBox(width: 9),
                            Expanded(
                              child: Text(
                                '${event.status.replaceAll('_', ' ')}${event.changedAt == null ? '' : ' · ${event.changedAt!.toLocal().toString().substring(0, 16)}'}',
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ],
              ),
            ),
          ),
        ],
      ],
    );
  }
}
