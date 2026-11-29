<?php

namespace App\Enums;

// Estados de un pedido. El inicial es "recibido".
enum EstadoPedido: string
{
    case Recibido = 'recibido';
    case Confirmado = 'confirmado';
    case EnPreparacion = 'en_preparacion';
    case Listo = 'listo';
    case EnCamino = 'en_camino';
    case Entregado = 'entregado';
    case Cancelado = 'cancelado';

    /**
     * US-10: nombre legible para el panel de métricas y el historial (US-21).
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Recibido => 'Recibido',
            self::Confirmado => 'Confirmado',
            self::EnPreparacion => 'En preparación',
            self::Listo => 'Listo',
            self::EnCamino => 'En camino',
            self::Entregado => 'Entregado',
            self::Cancelado => 'Cancelado',
        };
    }

    /**
     * US-21: estados a los que puede pasar un pedido desde este estado.
     * Es el único lugar donde se definen las transiciones.
     *
     * @return array<int, self>
     */
    public function siguientes(TipoEntrega $tipo): array
    {
        return match ($this) {
            self::Recibido => [self::Confirmado, self::EnPreparacion, self::Cancelado],
            self::Confirmado => [self::EnPreparacion, self::Cancelado],
            self::EnPreparacion => [self::Listo, self::Cancelado],
            self::Listo => $tipo === TipoEntrega::Domicilio
                ? [self::EnCamino, self::Entregado, self::Cancelado]
                : [self::Entregado, self::Cancelado],
            self::EnCamino => [self::Entregado, self::Cancelado],
            self::Entregado, self::Cancelado => [],
        };
    }

    public function puedePasarA(self $nuevo, TipoEntrega $tipo): bool
    {
        return in_array($nuevo, $this->siguientes($tipo), true);
    }
}
