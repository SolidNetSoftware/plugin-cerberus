<?php

class CerberusGroups extends CerberusModel
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getAllBuckets()
    {
        $query = http_build_query([
            'expand'    => 'group_',
            'q'         => 'limit:' . PHP_INT_MAX
        ]);

        $output = [];
        $response = $this->getCerb()->search(self::CERB_URI_BKT_SEARCH, $query);
        $this->jsonReader($response, $output);

        $ret = [];

        foreach ($output->results as $key => $bucket) {
            $var = [
                'bucketid' => $bucket->{'id'},
                'bucketname' => $bucket->{'name'}
            ];
            $bucketList = [];
            if (!empty($ret[$bucket->{'group_id'}]['buckets'])) {
                $bucketList = $ret[$bucket->{'group_id'}]['buckets'];
            }
            array_push($bucketList, $var);

            $ret[$bucket->{'group_id'}] = [
                'groupid' => $bucket->{'group_id'},
                'groupname' => $bucket->{'group_name'}
            ];
            $ret[$bucket->{'group_id'}]['buckets'] = $bucketList;
        }

        return $ret;
    }

    public function getGroupOrBucketEmail(int $bucket_id)
    {
        $query = http_build_query([
            'expand'    => 'replyto_,group_replyto_',
            'q'         => "id: $bucket_id"
        ]);

        $output = [];
        $response = $this->getCerb()->search(self::CERB_URI_BKT_SEARCH, $query);
        $this->jsonReader($response, $output);

        $result = $output->results[0] ?? null;
        return !empty($result->replyto_email) ? $result->replyto_email : ($result->group_replyto_email ?? null);
    }
}
