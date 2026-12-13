import 'dart:async';
import 'package:flutter/material.dart';
import '../models/league_models.dart';

class LiveClockText extends StatefulWidget {
  final LeagueMatch match;
  final TextStyle style;
  final bool showSeconds;

  const LiveClockText({
    super.key,
    required this.match,
    required this.style,
    this.showSeconds = false,
  });

  @override
  State<LiveClockText> createState() => _LiveClockTextState();
}

class _LiveClockTextState extends State<LiveClockText> {
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _syncTimer();
  }

  @override
  void didUpdateWidget(covariant LiveClockText oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.match.status != widget.match.status ||
        oldWidget.match.matchPhase != widget.match.matchPhase ||
        oldWidget.match.periodStartedAt != widget.match.periodStartedAt) {
      _syncTimer();
    }
  }

  void _syncTimer() {
    _timer?.cancel();
    _timer = null;
    if (widget.match.status == 'live' && widget.match.matchPhase != 'halftime') {
      _timer = Timer.periodic(const Duration(seconds: 1), (_) {
        if (mounted) setState(() {});
      });
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Text(
      widget.match.liveClockLabel(showSeconds: widget.showSeconds),
      style: widget.style,
    );
  }
}
