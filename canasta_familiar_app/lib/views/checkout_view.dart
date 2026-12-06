import 'package:flutter/material.dart';

import '../state/app_state.dart';

class CheckoutView extends StatefulWidget {
  const CheckoutView({super.key, required this.estado});

  final AppState estado;

  @override
  State<CheckoutView> createState() => _CheckoutViewState();
}

class _CheckoutViewState extends State<CheckoutView> {
  final _buscarCliente = TextEditingController();
  final _monto = TextEditingController();
  bool _comprobanteMostrado = false;

  @override
  void initState() {
    super.initState();
    _monto.text = widget.estado.montoRecibido;
  }

  @override
  void dispose() {
    _buscarCliente.dispose();
    _monto.dispose();
    super.dispose();
  }

  void _mostrarComprobante(Map<String, dynamic> venta) {
    final numero = (venta['numero_comprobante'] ?? '').toString();
    final total = (venta['total'] ?? '0').toString();
    final vuelto = (venta['vuelto'] ?? '0').toString();

    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (context) => AlertDialog(
        title: const Text('Venta registrada'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Comprobante: $numero'),
            const SizedBox(height: 8),
            Text('Total: Bs $total'),
            Text('Vuelto: Bs $vuelto'),
          ],
        ),
        actions: [
          FilledButton(
            onPressed: () {
              Navigator.of(context).pop();
              widget.estado.cerrarComprobante();
            },
            child: const Text('Entendido'),
          ),
        ],
      ),
    );
  }

  Future<void> _registrarCliente() async {
    await showDialog<void>(
      context: context,
      builder: (context) => _NuevoClienteDialog(estado: widget.estado),
    );
  }

  @override
  Widget build(BuildContext context) {
    final estado = widget.estado;
    final venta = estado.ventaConfirmada;
    if (venta != null && !_comprobanteMostrado) {
      _comprobanteMostrado = true;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) _mostrarComprobante(venta);
      });
    }

    final theme = Theme.of(context);
    final cliente = estado.clienteSeleccionado;

    return Column(
      children: [
        if (estado.error != null)
          MaterialBanner(
            content: Text(estado.error!),
            leading: const Icon(Icons.info_outline),
            actions: [
              TextButton(
                onPressed: estado.limpiarError,
                child: const Text('Entendido'),
              ),
            ],
          ),
        Expanded(
          child: ListView(
            padding: const EdgeInsets.fromLTRB(20, 8, 20, 20),
            children: [
              Row(
                children: [
                  IconButton(
                    icon: const Icon(Icons.arrow_back),
                    onPressed: estado.volverAlCarrito,
                  ),
                  const Text(
                    'Checkout',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              const Text(
                'Cliente',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: _buscarCliente,
                decoration: const InputDecoration(
                  hintText: 'Buscar por CI o nombre...',
                  prefixIcon: Icon(Icons.search),
                  border: OutlineInputBorder(),
                ),
                onChanged: estado.buscarClientes,
              ),
              if (cliente != null) ...[
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 10,
                  ),
                  decoration: BoxDecoration(
                    color: theme.colorScheme.primaryContainer,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Row(
                    children: [
                      Icon(
                        Icons.check_circle,
                        color: theme.colorScheme.onPrimaryContainer,
                        size: 18,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          '(*) ${cliente.etiqueta}',
                          style: TextStyle(
                            color: theme.colorScheme.onPrimaryContainer,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              if (estado.resultadosClientes.isNotEmpty)
                const SizedBox(height: 8),
              ...estado.resultadosClientes.map(
                (resultado) => ListTile(
                  leading: const Icon(Icons.person_outline),
                  title: Text(resultado.etiqueta),
                  selected: cliente?.id == resultado.id,
                  selectedTileColor: theme.colorScheme.primaryContainer,
                  onTap: () => estado.seleccionarCliente(resultado),
                ),
              ),
              Align(
                alignment: Alignment.centerLeft,
                child: TextButton.icon(
                  onPressed: _registrarCliente,
                  icon: const Icon(Icons.person_add_alt_1),
                  label: const Text('Registrar nuevo cliente'),
                ),
              ),
              const SizedBox(height: 12),
              const Text('Pago', style: TextStyle(fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              Wrap(
                spacing: 10,
                children: [
                  ChoiceChip(
                    label: const Text('Efectivo'),
                    selected: estado.metodoPago == 'efectivo',
                    onSelected: (_) => estado.cambiarMetodoPago('efectivo'),
                  ),
                  ChoiceChip(
                    label: const Text('QR'),
                    selected: estado.metodoPago == 'qr',
                    onSelected: (_) => estado.cambiarMetodoPago('qr'),
                  ),
                ],
              ),
              if (estado.metodoPago == 'efectivo') ...[
                const SizedBox(height: 16),
                TextField(
                  controller: _monto,
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                  decoration: const InputDecoration(
                    labelText: 'Monto recibido',
                    border: OutlineInputBorder(),
                    prefixText: 'Bs ',
                  ),
                  onChanged: (valor) {
                    estado.cambiarMontoRecibido(valor);
                  },
                ),
              ],
              const SizedBox(height: 12),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Vuelto'),
                  Text(
                    'Bs ${estado.vuelto.toStringAsFixed(2)}',
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Resumen'),
                          Text('${estado.totalItems} ítems'),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text(
                            'Total',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                          Text(
                            'Bs ${estado.totalCarrito.toStringAsFixed(2)}',
                            style: const TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 18,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: cliente == null || estado.procesando
                      ? null
                      : estado.confirmarVenta,
                  child: estado.procesando
                      ? const SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Confirmar venta'),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _NuevoClienteDialog extends StatefulWidget {
  const _NuevoClienteDialog({required this.estado});

  final AppState estado;

  @override
  State<_NuevoClienteDialog> createState() => _NuevoClienteDialogState();
}

class _NuevoClienteDialogState extends State<_NuevoClienteDialog> {
  final _nombres = TextEditingController();
  final _paterno = TextEditingController();
  final _materno = TextEditingController();
  final _ci = TextEditingController();
  final _celular = TextEditingController();
  final _correo = TextEditingController();

  @override
  void dispose() {
    _nombres.dispose();
    _paterno.dispose();
    _materno.dispose();
    _ci.dispose();
    _celular.dispose();
    _correo.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final estado = widget.estado;

    return AlertDialog(
      title: const Text('Registrar cliente'),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            _campo('Nombres', _nombres),
            const SizedBox(height: 10),
            _campo('Apellido paterno', _paterno),
            const SizedBox(height: 10),
            _campo('Apellido materno', _materno),
            const SizedBox(height: 10),
            _campo('CI', _ci),
            const SizedBox(height: 10),
            _campo('Celular', _celular),
            const SizedBox(height: 10),
            _campo('Correo', _correo),
            if (estado.error != null)
              Padding(
                padding: const EdgeInsets.only(top: 10),
                child: Text(
                  estado.error!,
                  style: TextStyle(color: Theme.of(context).colorScheme.error),
                ),
              ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Cancelar'),
        ),
        FilledButton(
          onPressed: () async {
            await estado.registrarCliente(
              nombres: _nombres.text,
              apellidoPaterno: _paterno.text,
              apellidoMaterno: _materno.text,
              ci: _ci.text,
              celular: _celular.text,
              correo: _correo.text,
            );
            if (!context.mounted) return;
            if (estado.error == null) Navigator.of(context).pop();
          },
          child: const Text('Guardar'),
        ),
      ],
    );
  }

  Widget _campo(String etiqueta, TextEditingController controlador) {
    return TextField(
      controller: controlador,
      decoration: InputDecoration(
        labelText: etiqueta,
        border: const OutlineInputBorder(),
      ),
    );
  }
}
