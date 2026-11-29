import 'package:flutter/material.dart';

import '../api/civic_sauti_api.dart';
import '../main.dart';
import '../models/civic_sauti_models.dart';

class MyReportsScreen extends StatefulWidget {
  const MyReportsScreen({
    required this.api,
    required this.user,
    required this.refreshKey,
    required this.onSignIn,
    super.key,
  });

  final CivicSautiApi api;
  final CivicSautiUser? user;
  final int refreshKey;
  final VoidCallback onSignIn;

  @override
  State<MyReportsScreen> createState() => _MyReportsScreenState();
}

class _MyReportsScreenState extends State<MyReportsScreen> {
  List<CivicReport> _reports = const [];
  bool _loading = false;
  Object? _error;
  int _requestGeneration = 0;

  @override
  void initState() {
    super.initState();
    if (widget.user != null) _load();
  }

  @override
  void didUpdateWidget(covariant MyReportsScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.user?.id != oldWidget.user?.id ||
        widget.refreshKey != oldWidget.refreshKey) {
      if (widget.user == null) {
        _requestGeneration++;
        setState(() {
          _reports = const [];
          _error = null;
          _loading = false;
        });
      } else {
        _load();
      }
    }
  }

  Future<void> _load() async {
    final generation = ++_requestGeneration;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final reports = await widget.api.myReports();
      if (mounted && generation == _requestGeneration) {
        setState(() => _reports = reports);
      }
    } on Object catch (error) {
      if (mounted && generation == _requestGeneration) {
        setState(() => _error = error);
      }
    } finally {
      if (mounted && generation == _requestGeneration) {
        setState(() => _loading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    if (widget.user == null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.assignment_outlined,
                size: 56,
                color: CivicSautiApp.navy,
              ),
              const SizedBox(height: 12),
              Text(
                'Sign in to view your reports',
                style: Theme.of(context).textTheme.titleLarge,
              ),
              const SizedBox(height: 8),
              const Text(
                'Reports you submit anonymously are not linked to your account. Use the private reference and code to track those reports.',
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 14),
              FilledButton(
                onPressed: widget.onSignIn,
                child: const Text('Sign in'),
              ),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(18),
        children: [
          Text(
            'My reports',
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(
              color: const Color(0xFF152537),
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 6),
          const Text(
            'Private reports submitted while signed in to your account.',
            style: TextStyle(color: Color(0xFF647487)),
          ),
          const SizedBox(height: 14),
          if (_loading && _reports.isEmpty)
            const Padding(
              padding: EdgeInsets.all(24),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_error != null)
            Card(
              child: ListTile(
                leading: const Icon(Icons.error_outline),
                title: const Text('Could not load your reports'),
                subtitle: Text(_error.toString()),
                trailing: IconButton(
                  onPressed: _load,
                  tooltip: 'Retry',
                  icon: const Icon(Icons.refresh),
                ),
              ),
            )
          else if (_reports.isEmpty)
            const Card(
              child: Padding(
                padding: EdgeInsets.all(22),
                child: Column(
                  children: [
                    Icon(
                      Icons.inbox_outlined,
                      size: 42,
                      color: Color(0xFF647487),
                    ),
                    SizedBox(height: 10),
                    Text(
                      'No account-linked reports yet.',
                      style: TextStyle(fontWeight: FontWeight.w700),
                    ),
                    SizedBox(height: 5),
                    Text(
                      'Your account reports will appear here after submission.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Color(0xFF647487)),
                    ),
                  ],
                ),
              ),
            )
          else
            ..._reports.map((report) => ReportListCard(report: report)),
        ],
      ),
    );
  }
}

class ReportListCard extends StatelessWidget {
  const ReportListCard({required this.report, super.key});

  final CivicReport report;

  @override
  Widget build(BuildContext context) {
    final statusColor = switch (report.status.toLowerCase()) {
      'resolved' || 'closed' => const Color(0xFF087A51),
      'in_review' || 'under_review' => const Color(0xFFB36B00),
      'rejected' => const Color(0xFFB42318),
      _ => const Color(0xFF1471DC),
    };
    final submitted = report.submittedAt?.toLocal();

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Text(
                    report.title,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      color: const Color(0xFF173144),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: .1),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    report.status.replaceAll('_', ' '),
                    style: TextStyle(
                      color: statusColor,
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              report.category,
              style: const TextStyle(color: Color(0xFF647487)),
            ),
            const SizedBox(height: 10),
            Wrap(
              spacing: 14,
              runSpacing: 8,
              children: [
                Text(
                  'Ref: ${report.reference}',
                  style: const TextStyle(fontWeight: FontWeight.w600),
                ),
                if (submitted != null)
                  Text(
                    'Submitted ${submitted.year}-${submitted.month.toString().padLeft(2, '0')}-${submitted.day.toString().padLeft(2, '0')}',
                    style: const TextStyle(color: Color(0xFF647487)),
                  ),
                if (report.evidenceCount > 0)
                  Text(
                    '${report.evidenceCount} evidence file(s)',
                    style: const TextStyle(color: Color(0xFF647487)),
                  ),
              ],
            ),
            if (report.statusHistory.isNotEmpty) ...[
              const SizedBox(height: 12),
              for (final event in report.statusHistory)
                Padding(
                  padding: const EdgeInsets.only(top: 5),
                  child: Row(
                    children: [
                      const Icon(
                        Icons.circle,
                        size: 7,
                        color: CivicSautiApp.brandGreen,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          '${event.status.replaceAll('_', ' ')}${event.changedAt == null ? '' : ' · ${event.changedAt!.toLocal().toString().substring(0, 10)}'}',
                          style: const TextStyle(
                            color: Color(0xFF647487),
                            fontSize: 12,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ],
        ),
      ),
    );
  }
}
