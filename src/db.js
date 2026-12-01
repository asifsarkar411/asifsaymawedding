const { MongoClient } = require('mongodb');

let cachedClient = null;
let cachedDb = null;

async function getDB() {
  if (cachedDb) return cachedDb;

  const uri = process.env.MONGODB_URI;
  if (!uri) {
    throw new Error('MONGODB_URI environment variable is not set.');
  }

  if (!cachedClient) {
    cachedClient = new MongoClient(uri, {
      maxPoolSize: 10,
      serverSelectionTimeoutMS: 8000,
    });
    await cachedClient.connect();
  }

  const dbName = process.env.MONGODB_DB || 'wedding_db';
  cachedDb = cachedClient.db(dbName);
  return cachedDb;
}

module.exports = { getDB };
