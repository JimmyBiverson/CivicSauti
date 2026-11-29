import 'package:flutter/material.dart';

import '../api/civic_sauti_api.dart';
import '../main.dart';
import '../models/civic_sauti_models.dart';
import 'account_screen.dart';
import 'my_reports_screen.dart';
import 'report_screen.dart';
import 'track_report_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({required this.api, super.key});

  final CivicSautiApi api;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _tab = 0;
  CivicSautiUser? _user;
  List<String> _categories = const [];
  Object? _categoriesError;
  Object? _sessionError;
  bool _loadingCategories = true;
  bool _loadingSession = true;
  int _reportsRefreshKey = 0;
  int _authGeneration = 0;

  @override
  void initState() {
    super.initState();
    _restoreUser();
    _loadCategories();
  }

  Future<void> _restoreUser() async {
    final generation = _authGeneration;
    try {
      final user = await widget.api.restoreSession();
      if (mounted && generation == _authGeneration) {
        setState(() => _user = user);
      }
    } on Object catch (error) {
      if (mounted && generation == _authGeneration) {
        setState(() {
          _user = null;
          _sessionError = error;
        });
      }
    } finally {
      if (mounted && generation == _authGeneration) {
        setState(() => _loadingSession = false);
      }
    }
  }

  Future<void> _loadCategories() async {
    setState(() {
      _loadingCategories = true;
      _categoriesError = null;
    });
    try {
      final categories = await widget.api.categories();
      if (mounted) setState(() => _categories = categories);
    } on Object catch (error) {
      if (mounted) setState(() => _categoriesError = error);
    } finally {
      if (mounted) setState(() => _loadingCategories = false);
    }
  }

  Future<void> _openAccount() async {
    final user = await Navigator.of(context).push<CivicSautiUser>(
      MaterialPageRoute(builder: (_) => AccountScreen(api: widget.api)),
    );
    if (user != null && mounted) {
      setState(() {
        _authGeneration++;
        _user = user;
        _sessionError = null;
        _loadingSession = false;
      });
    }
  }

  Future<void> _signOut() async {
    _authGeneration++;
    Object? failure;
    try {
      await widget.api.logout();
    } on Object catch (error) {
      failure = error;
    }
    if (!mounted) return;
    setState(() {
      _user = null;
      _sessionError = null;
      _loadingSession = false;
    });
    if (failure != null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Signed out on this device. $failure')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final pages = <Widget>[
      HomeDashboard(
        categories: _categories,
        isLoading: _loadingCategories,
        error: _categoriesError,
        onRefresh: _loadCategories,
        onReport: () => setState(() => _tab = 1),
        onTrack: () => setState(() => _tab = 3),
      ),
      ReportScreen(
        api: widget.api,
        user: _user,
        categories: _categories,
        categoriesLoading: _loadingCategories,
        onReloadCategories: _loadCategories,
        onSubmitted: () => setState(() => _reportsRefreshKey++),
      ),
      MyReportsScreen(
        api: widget.api,
        user: _user,
        refreshKey: _reportsRefreshKey,
        onSignIn: _openAccount,
      ),
      TrackReportScreen(api: widget.api),
      ProfileScreen(
        user: _user,
        loading: _loadingSession,
        sessionError: _sessionError,
        onSignIn: _openAccount,
        onSignOut: _signOut,
      ),
    ];

    return Scaffold(
      appBar: AppBar(
        title: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Image.asset(
              'assets/branding/civicsauti-icon.png',
              width: 34,
              height: 34,
            ),
            const SizedBox(width: 9),
            const Text(
              'CivicSauti',
              style: TextStyle(fontWeight: FontWeight.w700),
            ),
          ],
        ),
        titleSpacing: 12,
        actions: [
          if (_user == null)
            TextButton(
              onPressed: _openAccount,
              style: TextButton.styleFrom(foregroundColor: Colors.white),
              child: const Text('Sign in'),
            )
          else
            Padding(
              padding: const EdgeInsets.only(right: 14),
              child: CircleAvatar(
                backgroundColor: Colors.white.withValues(alpha: .14),
                child: const Icon(Icons.person_outline, color: Colors.white),
              ),
            ),
        ],
      ),
      body: IndexedStack(index: _tab, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (index) => setState(() => _tab = index),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home),
            label: 'Home',
          ),
          NavigationDestination(
            icon: Icon(Icons.add_box_outlined),
            selectedIcon: Icon(Icons.add_box),
            label: 'Report',
          ),
          NavigationDestination(
            icon: Icon(Icons.assignment_outlined),
            selectedIcon: Icon(Icons.assignment),
            label: 'My reports',
          ),
          NavigationDestination(
            icon: Icon(Icons.manage_search),
            selectedIcon: Icon(Icons.fact_check),
            label: 'Track',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person),
            label: 'Profile',
          ),
        ],
      ),
    );
  }
}

class HomeDashboard extends StatelessWidget {
  const HomeDashboard({
    required this.categories,
    required this.isLoading,
    required this.error,
    required this.onRefresh,
    required this.onReport,
    required this.onTrack,
    super.key,
  });

  final List<String> categories;
  final bool isLoading;
  final Object? error;
  final Future<void> Function() onRefresh;
  final VoidCallback onReport;
  final VoidCallback onTrack;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(18, 20, 18, 30),
        children: [
          Text(
            'YOUR VOICE. YOUR NATION. YOUR FUTURE.',
            style: TextStyle(
              color: CivicSautiApp.brandGreen,
              fontSize: 11,
              fontWeight: FontWeight.w800,
              letterSpacing: 1.15,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'Speak up for a better community.',
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(
              color: const Color(0xFF152537),
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 8),
          const Text(
            'Report public service concerns securely and follow updates using your private reference.',
            style: TextStyle(color: Color(0xFF647487), height: 1.45),
          ),
          const SizedBox(height: 20),
          Card(
            clipBehavior: Clip.antiAlias,
            color: CivicSautiApp.navy,
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.shield_outlined,
                    color: Color(0xFF9DE3C0),
                    size: 29,
                  ),
                  const SizedBox(height: 12),
                  Text(
                    'Your report. Your choice.',
                    style: Theme.of(context).textTheme.titleLarge?.copyWith(
                      color: Colors.white,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 7),
                  const Text(
                    'Submit anonymously or sign in to keep reports connected to your account.',
                    style: TextStyle(color: Color(0xFFD8E9EF), height: 1.45),
                  ),
                  const SizedBox(height: 16),
                  FilledButton.icon(
                    onPressed: onReport,
                    icon: const Icon(Icons.add),
                    label: const Text('Submit a report'),
                    style: FilledButton.styleFrom(
                      backgroundColor: CivicSautiApp.brandGreen,
                      foregroundColor: Colors.white,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 20),
          Row(
            children: [
              Expanded(
                child: _QuickAction(
                  icon: Icons.search,
                  label: 'Track a report',
                  onTap: onTrack,
                ),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: _QuickAction(
                  icon: Icons.lock_outline,
                  label: 'Private by design',
                ),
              ),
            ],
          ),
          const SizedBox(height: 25),
          Text(
            'Report categories',
            style: Theme.of(context).textTheme.titleMedium?.copyWith(
              color: const Color(0xFF173144),
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 10),
          if (isLoading)
            const Center(
              child: Padding(
                padding: EdgeInsets.all(18),
                child: CircularProgressIndicator(),
              ),
            )
          else if (error != null)
            Card(
              child: ListTile(
                leading: const Icon(Icons.cloud_off_outlined),
                title: const Text('Categories could not be loaded'),
                subtitle: Text(error.toString()),
                trailing: IconButton(
                  onPressed: onRefresh,
                  icon: const Icon(Icons.refresh),
                  tooltip: 'Retry',
                ),
              ),
            )
          else if (categories.isEmpty)
            const Card(
              child: Padding(
                padding: EdgeInsets.all(16),
                child: Text('There are no report categories available yet.'),
              ),
            )
          else
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: categories
                  .map(
                    (category) => Chip(
                      avatar: const Icon(
                        Icons.check_circle_outline,
                        size: 17,
                        color: CivicSautiApp.brandGreen,
                      ),
                      label: Text(category),
                      backgroundColor: Colors.white,
                      side: const BorderSide(color: Color(0xFFE4EAF0)),
                    ),
                  )
                  .toList(),
            ),
          const SizedBox(height: 20),
          const Card(
            child: Padding(
              padding: EdgeInsets.all(16),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(Icons.info_outline, color: CivicSautiApp.navy),
                  SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      'Share information you believe to be accurate. Reports are private by default; submitting a report does not mean an allegation has been verified.',
                      style: TextStyle(height: 1.45, color: Color(0xFF526477)),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _QuickAction extends StatelessWidget {
  const _QuickAction({required this.icon, required this.label, this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(icon, color: CivicSautiApp.brandGreen),
              const SizedBox(height: 9),
              Text(
                label,
                style: const TextStyle(
                  color: Color(0xFF173144),
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class ProfileScreen extends StatelessWidget {
  const ProfileScreen({
    required this.user,
    required this.loading,
    required this.sessionError,
    required this.onSignIn,
    required this.onSignOut,
    super.key,
  });

  final CivicSautiUser? user;
  final bool loading;
  final Object? sessionError;
  final VoidCallback onSignIn;
  final VoidCallback onSignOut;

  @override
  Widget build(BuildContext context) {
    if (loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (user == null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.account_circle_outlined,
                size: 64,
                color: CivicSautiApp.navy,
              ),
              const SizedBox(height: 12),
              Text(
                'Your CivicSauti account',
                style: Theme.of(context).textTheme.titleLarge,
              ),
              const SizedBox(height: 8),
              const Text(
                'Sign in to view reports associated with your account, or submit anonymously without an account.',
                textAlign: TextAlign.center,
              ),
              if (sessionError != null) ...[
                const SizedBox(height: 8),
                Text(
                  'Could not restore your previous session: $sessionError',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Theme.of(context).colorScheme.error),
                ),
              ],
              const SizedBox(height: 18),
              FilledButton(
                onPressed: onSignIn,
                child: const Text('Sign in or create account'),
              ),
            ],
          ),
        ),
      );
    }
    return ListView(
      padding: const EdgeInsets.all(18),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(18),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 27,
                  backgroundColor: const Color(0xFFE4F6ED),
                  child: const Icon(
                    Icons.person_outline,
                    color: CivicSautiApp.brandGreen,
                    size: 30,
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        user!.name,
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      const SizedBox(height: 4),
                      Text(
                        user!.email,
                        style: const TextStyle(color: Color(0xFF647487)),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),
        const Card(
          child: ListTile(
            leading: Icon(
              Icons.verified_user_outlined,
              color: CivicSautiApp.brandGreen,
            ),
            title: Text('Account security'),
            subtitle: Text('This device uses a protected API session.'),
          ),
        ),
        const SizedBox(height: 12),
        OutlinedButton.icon(
          onPressed: onSignOut,
          icon: const Icon(Icons.logout),
          label: const Text('Sign out'),
        ),
      ],
    );
  }
}
