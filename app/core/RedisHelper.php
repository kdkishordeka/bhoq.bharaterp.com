<?php
/**
 * RedisHelper - Advanced Redis utility class for PHP
 * Supports: connection pooling, basic get/set, hash, list, pub/sub, increment, expire, and more.
 */
class RedisHelper
{
    private static $redis = null;

    /**
     * Get Redis instance (singleton)
     */
    public static function getInstance()
    {
        if (self::$redis === null) {
            self::$redis = new Redis();
            self::$redis->connect('127.0.0.1', 6379);
            // Uncomment if you use Redis auth
            // self::$redis->auth('yourpassword');
            // Optional: select DB index
            // self::$redis->select(0);
        }
        return self::$redis;
    }

    // Basic key-value
    public static function set($key, $value, $ttl = 0)
    {
        $redis = self::getInstance();
        $value = serialize($value);
        if ($ttl > 0) {
            return $redis->setex($key, $ttl, $value);
        }
        return $redis->set($key, $value);
    }

    public static function get($key)
    {
        $redis = self::getInstance();
        $value = $redis->get($key);
        return $value !== false ? unserialize($value) : null;
    }

    public static function del($key)
    {
        $redis = self::getInstance();
        return $redis->del($key);
    }

    public static function exists($key)
    {
        $redis = self::getInstance();
        return $redis->exists($key);
    }

    public static function expire($key, $ttl)
    {
        $redis = self::getInstance();
        return $redis->expire($key, $ttl);
    }

    // Hashes
    public static function hSet($hash, $field, $value)
    {
        $redis = self::getInstance();
        return $redis->hSet($hash, $field, serialize($value));
    }

    public static function hGet($hash, $field)
    {
        $redis = self::getInstance();
        $value = $redis->hGet($hash, $field);
        return $value !== false ? unserialize($value) : null;
    }

    public static function hGetAll($hash)
    {
        $redis = self::getInstance();
        $data = $redis->hGetAll($hash);
        foreach ($data as $k => $v) {
            $data[$k] = unserialize($v);
        }
        return $data;
    }

    public static function hDel($hash, $field)
    {
        $redis = self::getInstance();
        return $redis->hDel($hash, $field);
    }

    // Lists (queues)
    public static function lPush($key, $value)
    {
        $redis = self::getInstance();
        return $redis->lPush($key, serialize($value));
    }

    public static function rPush($key, $value)
    {
        $redis = self::getInstance();
        return $redis->rPush($key, serialize($value));
    }

    public static function lPop($key)
    {
        $redis = self::getInstance();
        $value = $redis->lPop($key);
        return $value !== false ? unserialize($value) : null;
    }

    public static function rPop($key)
    {
        $redis = self::getInstance();
        $value = $redis->rPop($key);
        return $value !== false ? unserialize($value) : null;
    }

    public static function lRange($key, $start, $end)
    {
        $redis = self::getInstance();
        $list = $redis->lRange($key, $start, $end);
        foreach ($list as &$item) {
            $item = unserialize($item);
        }
        return $list;
    }

    // Pub/Sub
    public static function publish($channel, $message)
    {
        $redis = self::getInstance();
        return $redis->publish($channel, serialize($message));
    }

    // Note: subscribe is blocking, use with care
    public static function subscribe($channels, $callback)
    {
        $redis = self::getInstance();
        $redis->subscribe($channels, function ($redis, $chan, $msg) use ($callback) {
            $callback($chan, unserialize($msg));
        });
    }

    // Atomic increment/decrement
    public static function incr($key)
    {
        $redis = self::getInstance();
        return $redis->incr($key);
    }

    public static function decr($key)
    {
        $redis = self::getInstance();
        return $redis->decr($key);
    }

    // Flush all keys (use with caution!)
    public static function flushAll()
    {
        $redis = self::getInstance();
        return $redis->flushAll();
    }
}