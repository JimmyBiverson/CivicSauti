import 'package:file_picker/file_picker.dart';

class EvidenceFile {
  const EvidenceFile({required this.file, required this.sizeBytes});

  final PlatformFile file;
  final int sizeBytes;
}

class CivicSautiUser {
  const CivicSautiUser({
    required this.id,
    required this.name,
    required this.email,
  });

  final int id;
  final String name;
  final String email;

  factory CivicSautiUser.fromJson(Map<String, dynamic> json) {
    return CivicSautiUser(
      id: json['id'] as int,
      name: json['name'] as String,
      email: json['email'] as String,
    );
  }
}

class CivicReport {
  const CivicReport({
    required this.reference,
    required this.title,
    required this.category,
    required this.status,
    required this.submittedAt,
    required this.evidenceCount,
    this.statusHistory = const [],
  });

  final String reference;
  final String title;
  final String category;
  final String status;
  final DateTime? submittedAt;
  final int evidenceCount;
  final List<ReportStatusEvent> statusHistory;

  factory CivicReport.fromJson(Map<String, dynamic> json) {
    return CivicReport(
      reference: json['reference'] as String,
      title: json['title'] as String,
      category: json['category'] as String,
      status: json['status'] as String,
      submittedAt: DateTime.tryParse(json['submitted_at'] as String? ?? ''),
      evidenceCount: json['evidence_count'] as int? ?? 0,
      statusHistory: ReportStatusEvent.listFromJson(json['status_history']),
    );
  }
}

class ReportStatusEvent {
  const ReportStatusEvent({required this.status, required this.changedAt});

  final String status;
  final DateTime? changedAt;

  factory ReportStatusEvent.fromJson(Map<String, dynamic> json) {
    return ReportStatusEvent(
      status: json['status'] as String,
      changedAt: DateTime.tryParse(json['changed_at'] as String? ?? ''),
    );
  }

  static List<ReportStatusEvent> listFromJson(Object? value) {
    if (value is! List) return const [];
    return value
        .whereType<Map<String, dynamic>>()
        .map(ReportStatusEvent.fromJson)
        .toList();
  }
}

class AnonymousReportReceipt {
  const AnonymousReportReceipt({
    required this.reference,
    required this.trackingCode,
    required this.status,
    required this.evidenceCount,
  });

  final String reference;
  final String trackingCode;
  final String status;
  final int evidenceCount;

  factory AnonymousReportReceipt.fromJson(Map<String, dynamic> json) {
    return AnonymousReportReceipt(
      reference: json['reference'] as String,
      trackingCode: json['tracking_code'] as String,
      status: json['status'] as String,
      evidenceCount: json['evidence_count'] as int? ?? 0,
    );
  }
}

class TrackedReport {
  const TrackedReport({
    required this.reference,
    required this.title,
    required this.category,
    required this.description,
    required this.status,
    required this.submittedAt,
    required this.evidenceCount,
    this.statusHistory = const [],
  });

  final String reference;
  final String title;
  final String category;
  final String description;
  final String status;
  final DateTime? submittedAt;
  final int evidenceCount;
  final List<ReportStatusEvent> statusHistory;

  factory TrackedReport.fromJson(Map<String, dynamic> json) {
    return TrackedReport(
      reference: json['reference'] as String,
      title: json['title'] as String,
      category: json['category'] as String,
      description: json['description'] as String,
      status: json['status'] as String,
      submittedAt: DateTime.tryParse(json['submitted_at'] as String? ?? ''),
      evidenceCount: json['evidence_count'] as int? ?? 0,
      statusHistory: ReportStatusEvent.listFromJson(json['status_history']),
    );
  }
}
