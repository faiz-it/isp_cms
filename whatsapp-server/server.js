const { Client, LocalAuth } = require('whatsapp-web.js');
const express = require('express');
const qrcode = require('qrcode-terminal');
const cors = require('cors');

const app = express();
app.use(express.json());
app.use(cors());

const client = new Client({
    authStrategy: new LocalAuth()
});

client.on('qr', qr => {
    console.log('Scan QR Code:');
    qrcode.generate(qr, {small: true});
});

client.on('ready', () => {
    console.log('WhatsApp Ready!');
});

client.initialize();

app.post('/send', async (req, res) => {

    const number = req.body.number;
    const message = req.body.message;

    const chatId = number + "@c.us";

    try {
        await client.sendMessage(chatId, message);
        res.send({status:"Message sent"});
    } catch(err){
        res.send({status:"Error", error:err});
    }

});

app.listen(3000, () => {
    console.log("WhatsApp API running on port 3000");
});