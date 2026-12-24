# IP Symcon Addons

My addon modules for [IP-Symcon](https://www.symcon.de).

## HomeMatic Jalousie

Controls blinds where the up and down button are simply wired to a HomeMatic digital output.

## LED Matrix Display

Publishes live solar/power metrics (`PvPower`, `HousePower`, `ServerPower`, `GridPower`, and optional `Brightness`) as a retained JSON payload over MQTT on a configurable timer (`RefreshSeconds`, default `5 s`) or via `LMD_Update($id)`.
