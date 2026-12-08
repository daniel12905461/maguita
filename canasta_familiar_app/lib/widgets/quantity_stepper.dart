import 'package:flutter/material.dart';

class QuantityStepper extends StatelessWidget {
  const QuantityStepper({
    super.key,
    required this.cantidad,
    required this.onCambiar,
    this.habilitado = true,
    this.compacto = false,
  });

  final int cantidad;
  final ValueChanged<int> onCambiar;
  final bool habilitado;
  final bool compacto;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        _BotonStepper(
          icono: Icons.remove,
          habilitado: habilitado && cantidad > 1,
          compacto: compacto,
          onPressed: () => onCambiar(-1),
        ),
        SizedBox(
          width: compacto ? 22 : 36,
          child: Center(
            child: Text(
              '$cantidad',
              style: TextStyle(
                fontWeight: FontWeight.w700,
                fontSize: compacto ? 13 : 14,
              ),
            ),
          ),
        ),
        _BotonStepper(
          icono: Icons.add,
          habilitado: habilitado,
          compacto: compacto,
          onPressed: () => onCambiar(1),
        ),
      ],
    );
  }
}

class _BotonStepper extends StatelessWidget {
  const _BotonStepper({
    required this.icono,
    required this.habilitado,
    required this.compacto,
    required this.onPressed,
  });

  final IconData icono;
  final bool habilitado;
  final bool compacto;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final size = compacto ? 24.0 : 34.0;

    return InkWell(
      onTap: habilitado ? onPressed : null,
      borderRadius: BorderRadius.circular(999),
      child: Container(
        width: size,
        height: size,
        decoration: BoxDecoration(
          color: habilitado
              ? theme.colorScheme.primaryContainer
              : theme.colorScheme.surfaceContainerHighest,
          shape: BoxShape.circle,
        ),
        child: Icon(
          icono,
          size: compacto ? 14 : 18,
          color: habilitado
              ? theme.colorScheme.onPrimaryContainer
              : theme.colorScheme.onSurfaceVariant,
        ),
      ),
    );
  }
}
