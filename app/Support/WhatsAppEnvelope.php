<?php
namespace App\Support;

/** Authenticated envelope parser. No database writes or member authorization. */
final class WhatsAppEnvelope {
    public static function parse(string $body, string $signature, string $secret, string $account, string $phone): array {
        if (strlen($body)>1048576 || $account==='' || $phone==='' || !WhatsAppIngress::authentic($body,$signature,$secret)) throw new \InvalidArgumentException('Webhook ditolak');
        $data=json_decode($body,true,32,JSON_THROW_ON_ERROR);
        if (!is_array($data) || ($data['object']??null)!=='whatsapp_business_account' || !is_array($data['entry']??null)) throw new \InvalidArgumentException('Envelope tidak valid');
        $out=[];
        foreach ($data['entry'] as $entry) {
            if (!is_array($entry) || ($entry['id']??null)!==$account) continue;
            foreach (($entry['changes']??[]) as $change) {
                if (!is_array($change) || ($change['field']??null)!=='messages') continue;
                $v=$change['value']??null;
                if (!is_array($v) || ($v['metadata']['phone_number_id']??null)!==$phone || ($v['messaging_product']??null)!=='whatsapp') continue;
                foreach (($v['messages']??[]) as $m) {
                    if (!is_array($m)) continue;
                    $id=$m['id']??null; $from=$m['from']??null;
                    if (!is_string($id)||!preg_match('/^wamid\.[A-Za-z0-9_+\/=.-]{1,500}$/D',$id)||!is_string($from)||!preg_match('/^[1-9][0-9]{6,14}$/D',$from)) continue;
                    $loc=WhatsAppIngress::location($m);
                    if ($loc===null) continue;
                    $out[$id]=['message_id'=>$id,'sender'=>$from,'location'=>$loc];
                }
            }
        }
        return array_values($out);
    }
}
