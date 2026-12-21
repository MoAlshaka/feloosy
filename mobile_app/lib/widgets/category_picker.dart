import 'package:flutter/material.dart';

import '../models/models.dart';
import '../core/theme.dart';

class CategoryPicker extends StatelessWidget {
  const CategoryPicker({
    super.key,
    required this.categories,
    required this.selectedId,
    required this.onSelected,
    this.type = 'expense',
  });

  final List<Category> categories;
  final int? selectedId;
  final ValueChanged<int> onSelected;
  final String type;

  @override
  Widget build(BuildContext context) {
    final visible = categories.where((category) => category.type == type).toList();

    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: [
        for (final category in visible)
          _Chip(
            label: category.name,
            color: _parse(category.color),
            selected: category.id == selectedId,
            onTap: () => onSelected(category.id),
          ),
      ],
    );
  }

  Color _parse(String hex) {
    final value = hex.replaceAll('#', '');
    final parsed = int.tryParse(value, radix: 16);
    if (parsed == null) return Tokens.primary;
    return Color(0xFF000000 | parsed);
  }
}

class _Chip extends StatelessWidget {
  const _Chip({required this.label, required this.color, required this.selected, required this.onTap});

  final String label;
  final Color color;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: selected ? color.withValues(alpha: 0.16) : Tokens.bgSoft,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: selected ? color : Tokens.line),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 8,
              height: 8,
              decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(3)),
            ),
            const SizedBox(width: 7),
            Text(
              label,
              style: TextStyle(
                fontSize: 13,
                fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                color: selected ? Tokens.text : Tokens.textDim,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
