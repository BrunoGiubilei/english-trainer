import { Injectable, signal } from '@angular/core';

@Injectable({ providedIn: 'root' })
export class RecorderService {
  readonly recording = signal(false);

  private mediaRecorder: MediaRecorder | null = null;
  private chunks: Blob[] = [];
  private stream: MediaStream | null = null;
  private resolveStop: ((blob: Blob) => void) | null = null;

  async start(): Promise<void> {
    this.stream = await navigator.mediaDevices.getUserMedia({ audio: true });

    const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
      ? 'audio/webm;codecs=opus'
      : undefined;

    this.chunks = [];
    this.mediaRecorder = new MediaRecorder(this.stream, mimeType ? { mimeType } : undefined);

    this.mediaRecorder.ondataavailable = (event) => {
      if (event.data.size > 0) this.chunks.push(event.data);
    };

    this.mediaRecorder.onstop = () => {
      const blob = new Blob(this.chunks, { type: this.chunks[0]?.type || 'audio/webm' });
      this.recording.set(false);
      this.stream?.getTracks().forEach((track) => track.stop());
      this.stream = null;
      this.resolveStop?.(blob);
      this.resolveStop = null;
    };

    this.mediaRecorder.start();
    this.recording.set(true);
  }

  stop(): Promise<Blob> {
    return new Promise((resolve) => {
      if (!this.mediaRecorder || this.mediaRecorder.state === 'inactive') {
        resolve(new Blob());
        return;
      }
      this.resolveStop = resolve;
      this.mediaRecorder.stop();
    });
  }
}
