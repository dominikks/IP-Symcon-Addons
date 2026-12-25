<?php

class LEDMatrixDisplay extends IPSModule
{
  public function Create()
  {
    parent::Create();

    $this->RegisterPropertyString("MQTTTopic", "");
    $this->RegisterPropertyInteger("RefreshSeconds", 5);
    $this->RegisterPropertyInteger("PvPower", 0);
    $this->RegisterPropertyInteger("ServerPower", 0);
    $this->RegisterPropertyInteger("GridPower", 0);
    $this->RegisterPropertyInteger("Brightness", 0);

    $this->ConnectParent('{C6D2AEB3-6E1F-4B2E-8E69-3A1A00246850}');

    $this->RegisterTimer("Refresh", 0, "LMD_Update(" . $this->InstanceID . ");");
  }

  public function ApplyChanges()
  {
    parent::ApplyChanges();

    $this->SetTimerInterval("Refresh", $this->ReadPropertyInteger("RefreshSeconds") * 1000);
  }

  private function ReadVariableOrDefault($propertyName, $default = 0)
  {
    $varid = $this->ReadPropertyInteger($propertyName);
    return IPS_VariableExists($varid) ? GetValue($varid) : $default;
  }

  private function SendMQTT($payload)
  {
    $topic = $this->ReadPropertyString("MQTTTopic");
    if (!$topic) {
      return;
    }

    // MQTT Server
    $Server['DataID'] = '{043EA491-0325-4ADD-8FC2-A30C8EEB4D3F}';
    $Server['PacketType'] = 3;
    $Server['QualityOfService'] = 0;
    $Server['Retain'] = true;
    $Server['Topic'] = $topic;
    $Server['Payload'] = $payload;
    $ServerJSON = json_encode($Server);

    $this->SendDebug(__FUNCTION__ . ' MQTT Server', $ServerJSON, 0);
    $resultServer = @$this->SendDataToParent($ServerJSON);

    // MQTT Client
    $Buffer['PacketType'] = 3;
    $Buffer['QualityOfService'] = 0;
    $Buffer['Retain'] = true;
    $Buffer['Topic'] = $topic;
    $Buffer['Payload'] = $payload;

    $Client['DataID'] = '{97475B04-67C3-A74D-C970-E9409B0EFA1D}';
    $Client['Buffer'] = $Buffer;
    $ClientJSON = json_encode($Client);

    $this->SendDebug(__FUNCTION__ . ' MQTT Client', $ClientJSON, 0);
    $resultClient = @$this->SendDataToParent($ClientJSON);

    if ($resultServer === false && $resultClient === false) {
      $last_error = error_get_last();
      if ($last_error) {
        echo $last_error['message'];
      }
    }
  }

  public function Update()
  {
    // PV meter reports generation as negative values (e.g. -500 -> 500 W)
    $rawPvPower = $this->ReadVariableOrDefault("PvPower", 0);
    $pvPower = max(0, -$rawPvPower);

    // Grid meter: positive = importing (usage), negative = exporting (supply)
    $gridPower = $this->ReadVariableOrDefault("GridPower", 0);
    $serverPower = $this->ReadVariableOrDefault("ServerPower", 0);

    // Total house consumption = solar generation + net grid import
    $housePower = max(0, $pvPower + $gridPower);

    $payload = [
      "PvPower" => $pvPower,
      "HousePower" => $housePower,
      "ServerPower" => $serverPower,
      "GridPower" => $gridPower
    ];

    // Only include Brightness when a variable is linked so the display keeps its default brightness otherwise
    $brightnessId = $this->ReadPropertyInteger("Brightness");
    if (IPS_VariableExists($brightnessId)) {
      $payload["Brightness"] = (int) GetValue($brightnessId);
    }

    $payload = json_encode($payload);
    $this->SendDebug(__FUNCTION__, $payload, 0);
    $this->SendMQTT($payload);
  }
}
